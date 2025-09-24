<?php
header("Content-Type: application/json");

require '../config/db.php';
require '../config/jwt.php';

// ✅ Allow POST or PUT for updates
if (!in_array($_SERVER['REQUEST_METHOD'], ['POST', 'PUT'])) {
    http_response_code(405);
    echo json_encode(["success" => false, "msg" => "Method not allowed. Use POST or PUT."]);
    exit;
}

// 🔒 Authenticate user
$user = get_authenticated_user();
if (!$user) {
    http_response_code(401);
    echo json_encode(["success" => false, "msg" => "Unauthorized"]);
    exit;
}

// ✅ Support JSON body
if (isset($_SERVER['CONTENT_TYPE']) && strpos($_SERVER['CONTENT_TYPE'], 'application/json') !== false) {
    $data = json_decode(file_get_contents("php://input"), true);
    if (is_array($data)) {
        foreach ($data as $key => $value) {
            $_POST[$key] = $value;
        }
    }
}

// 🔹 Helpers
function clean($data) { return trim($data); }
function cleanLower($data) { return strtolower(trim($data)); }

function normalizeFilesArray($files){
    $out=[]; 
    if(!isset($files['name'])) return $out;
    if(is_array($files['name'])){
        foreach($files['name'] as $i=>$name){
            $out[]=[
                'name'=>$files['name'][$i],
                'type'=>$files['type'][$i],
                'tmp_name'=>$files['tmp_name'][$i],
                'error'=>$files['error'][$i],
                'size'=>$files['size'][$i]
            ];
        }
    } else {
        $out[]=$files;
    }
    return $out;
}

function uploadFile($file,$folder="uploads",$allowed=[],$maxMB=5){
    if(!isset($file['name']) || $file['error']!=0) return '';
    $ext=strtolower(pathinfo($file['name'],PATHINFO_EXTENSION));
    if(!in_array($ext,$allowed)) { echo json_encode(["success"=>false,"msg"=>"Invalid file type: $ext"]); exit; }
    if($file['size'] > $maxMB*1024*1024){ echo json_encode(["success"=>false,"msg"=>"File size exceeds {$maxMB}MB"]); exit; }
    if(!is_dir($folder)) mkdir($folder,0777,true);
    $fn=uniqid() . "_" . strtolower(basename($file['name']));
    $target="$folder/$fn";
    if(move_uploaded_file($file['tmp_name'],$target)) return $target;
    return '';
}

// ✅ Room upload helper (max 2 files per room)
function uploadRoomFiles($key){
    $paths = ["",""];
    if(isset($_FILES[$key])){
        $files = normalizeFilesArray($_FILES[$key]);
        if(count($files) > 2){ echo json_encode(["success"=>false,"msg"=>"Max 2 files allowed for $key"]); exit; }
        foreach($files as $i=>$file){
            $up = uploadFile($file,"uploads",["jpg","jpeg","png"],10);
            if($up) $paths[$i] = $up;
        }
    }
    return $paths;
}

// ✅ Required property_id
if(!isset($_POST['property_id'])){ echo json_encode(["success"=>false,"msg"=>"Missing property_id"]); exit; }
$property_id = intval($_POST['property_id']);

// 🔹 Fetch existing property
$res = $conn->prepare("SELECT * FROM properties WHERE property_id=?");
$res->bind_param("i",$property_id); 
$res->execute(); 
$old = $res->get_result()->fetch_assoc(); 
$res->close();
if(!$old) { echo json_encode(["success"=>false,"msg"=>"Property not found"]); exit; }

// 🔑 Ownership check
if ($user['role'] !== 'admin' && $old['user_id'] != $user['user_id']) {
    echo json_encode(["success"=>false,"msg"=>"Not allowed to update this property"]);
    exit;
}

// 🔹 Allowed update fields (no latitude/longitude)
$allowed_fields = [
  "user_id","category_id","type_id","property_name","property_address","description",
  "beds","baths","sqft","parking","year_built","price",
  "ownership_details","amenities","acres"
];

$updates = []; $types = ""; $vals = [];
foreach($allowed_fields as $f){
    if(isset($_POST[$f]) && $_POST[$f] !== ""){
        $val = in_array($f, ["property_name","property_address","description","ownership_details"]) ? clean($_POST[$f]) : $_POST[$f];
        if($f==="amenities") {
            $val = is_array($_POST['amenities']) ? json_encode($_POST['amenities']) : $_POST['amenities'];
        }
        $updates[] = "$f = ?";
        if(in_array($f, ['user_id','category_id','type_id','beds','baths','parking','year_built'])) { $types .= "i"; $vals[] = intval($val); }
        elseif(in_array($f, ['sqft','acres','price'])) { $types .= "d"; $vals[] = floatval($val); }
        else { $types .= "s"; $vals[] = $val; }
    }
}

// 🔹 File uploads
$gallery = json_decode($old['gallery_imgs'], true) ?: [];
$documents = json_decode($old['property_documents'], true) ?: [];
$thumb_path = $old['property_thumbnail'];

if(isset($_FILES['property_thumbnail']) && $_FILES['property_thumbnail']['error']!=4){
    $u = uploadFile($_FILES['property_thumbnail'],"uploads",["jpg","jpeg","png"],5);
    if($u){ $thumb_path = $u; $updates[]="property_thumbnail=?"; $types.="s"; $vals[]=$thumb_path; }
}
if(isset($_FILES['gallery_imgs'])){
    foreach(normalizeFilesArray($_FILES['gallery_imgs']) as $file){
        $u = uploadFile($file,"uploads",["jpg","jpeg","png"],10);
        if($u) $gallery[] = $u;
    }
    $updates[]="gallery_imgs=?"; $types.="s"; $vals[]=json_encode($gallery);
}
if(isset($_FILES['property_documents'])){
    foreach(normalizeFilesArray($_FILES['property_documents']) as $file){
        $u = uploadFile($file,"uploads",["jpg","jpeg","png","pdf","doc","docx"],5);
        if($u) $documents[] = $u;
    }
    $updates[]="property_documents=?"; $types.="s"; $vals[]=json_encode($documents);
}

// 🔹 Room images (only for logic1 categories)
$category_id = intval($_POST['category_id'] ?? $old['category_id']);
$logic1 = [1,5,6,7]; 

if(in_array($category_id,$logic1)){
    $roomFields = [
        "living_room","kitchen","bedroom","bathroom","pooja_hall"
    ];
    foreach($roomFields as $room){
        list($r1,$r2) = uploadRoomFiles($room);
        if($r1){ $updates[] = "{$room}1=?"; $types.="s"; $vals[]=$r1; }
        if($r2){ $updates[] = "{$room}2=?"; $types.="s"; $vals[]=$r2; }
    }
}

// ✅ Ensure at least one update
if(empty($updates)){ echo json_encode(["success"=>false,"msg"=>"No fields to update"]); exit; }

// 🔹 Final SQL UPDATE
$sql = "UPDATE properties SET " . implode(", ", $updates) . " WHERE property_id=?";
$types .= "i"; $vals[] = $property_id;

$stmt = $conn->prepare($sql);
if($stmt === false){ echo json_encode(["success"=>false,"msg"=>$conn->error]); exit; }

// ✅ Bind dynamically and execute
$stmt->bind_param($types, ...$vals);
$ok = $stmt->execute();

if($ok) {
    echo json_encode(["success" => true, "msg" => "Property updated successfully", "property_id" => $property_id]);
} else {
    echo json_encode(["success" => false, "msg" => $stmt->error]);
}

$stmt->close();
$conn->close();
