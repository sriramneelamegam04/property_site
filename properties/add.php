<?php
header("Content-Type: application/json");
require '../config/db.php';
require '../config/jwt.php';

// ✅ Method validation
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["success"=>false,"msg"=>"Method Not Allowed. Use POST"]);
    exit;
}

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

// ✅ Helpers
function clean($data) { return trim($data); }
function cleanLower($data) { return strtolower(trim($data)); }

function check_required($fields, $source) {
    foreach($fields as $field) {
        if(!isset($source[$field]) || $source[$field] === '') {
            echo json_encode(["success"=>false,"msg"=>"Missing field: $field"]); exit;
        }
    }
}

function normalizeFilesArray($files) {
    $result = [];
    if (is_array($files['name'])) {
        foreach ($files['name'] as $i => $name) {
            $result[] = [
                'name' => $files['name'][$i],
                'type' => $files['type'][$i],
                'tmp_name' => $files['tmp_name'][$i],
                'error' => $files['error'][$i],
                'size' => $files['size'][$i]
            ];
        }
    } else {
        $result[] = $files;
    }
    return $result;
}

function uploadFile($file, $folder="uploads", $allowedTypes=[], $maxSizeMB=5) {
    if(!isset($file['name']) || $file['error'] != 0) return '';
    $ext = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));
    if(!in_array($ext, $allowedTypes)) {
        echo json_encode(["success"=>false,"msg"=>"Invalid file type: $ext"]); exit;
    }
    if($file["size"] > ($maxSizeMB * 1024 * 1024)) {
        echo json_encode(["success"=>false,"msg"=>"File size exceeds {$maxSizeMB}MB"]); exit;
    }
    if(!is_dir($folder)) mkdir($folder,0777,true);
    $filename = uniqid() . "_" . strtolower(basename($file["name"]));
    $target = $folder . "/" . $filename;
    if(move_uploaded_file($file["tmp_name"], $target)) return $target;
    return '';
}

// ✅ Room uploads (max 2 each)
function uploadRoomFiles($roomKey){
    $result = ["",""];
    if(isset($_FILES[$roomKey])){
        $files = normalizeFilesArray($_FILES[$roomKey]);
        if(count($files) > 2){
            echo json_encode(["success"=>false,"msg"=>"Max 2 files allowed for $roomKey"]); exit;
        }
        foreach($files as $i=>$file){
            $up = uploadFile($file,"uploads",["jpg","jpeg","png"],10);
            if($up) $result[$i] = $up;
        }
    }
    return $result;
}

// 🔑 Ownership rule
$user_id = ($user['role'] === 'admin' && isset($_POST['user_id']))
    ? intval($_POST['user_id'])
    : $user['user_id'];

$category_id = intval($_POST['category_id'] ?? 0);
$type_id     = intval($_POST['type_id'] ?? 0);
$property_address = clean($_POST['property_address'] ?? '');
$property_name    = clean($_POST['property_name'] ?? '');

$logic1 = [1,5,6,7]; // home, apartment, villa
$logic2 = [2,3,4];   // land, plot, commercial building

if(in_array($category_id, $logic1)) {
    // ✅ All fields required
    check_required(
        ["property_name","property_address","description","beds","baths","sqft","parking","year_built","price"],
        $_POST
    );

    $description   = clean($_POST['description']);
    $beds          = intval($_POST['beds']);
    $baths         = intval($_POST['baths']);
    $sqft          = intval($_POST['sqft']);
    $parking       = intval($_POST['parking']);
    $year_built    = intval($_POST['year_built']);
    $price         = floatval($_POST['price']);

    // ✅ Duplicate check without latitude/longitude
    $dupCheck = $conn->prepare("SELECT property_id FROM properties 
        WHERE LOWER(property_name)=? AND LOWER(property_address)=? AND price=? LIMIT 1");
    $pnLower = cleanLower($property_name);
    $paLower = cleanLower($property_address);
    $dupCheck->bind_param("ssd", $pnLower, $paLower, $price);
    $dupCheck->execute(); 
    $dupCheck->store_result();
    if ($dupCheck->num_rows > 0) { 
        echo json_encode(["success"=>false,"msg"=>"Duplicate property exists"]); 
        exit; 
    }
    $dupCheck->close();

    // ✅ Uploads
    $thumbnail = uploadFile($_FILES['property_thumbnail'] ?? [], "uploads", ["jpg","jpeg","png"], 5);

    $gallery=[]; 
    if(isset($_FILES['gallery_img'])) {
        foreach(normalizeFilesArray($_FILES['gallery_img']) as $file) {
            $up = uploadFile($file,"uploads",["jpg","jpeg","png"],10);
            if($up) $gallery[]=$up;
        }
    }
    $documents=[];
    if(isset($_FILES['property_documents'])) {
        foreach(normalizeFilesArray($_FILES['property_documents']) as $file) {
            $up = uploadFile($file,"uploads",["jpg","jpeg","png","pdf","doc","docx"],5);
            if($up) $documents[]=$up;
        }
    }

    $gallery_json   = json_encode($gallery);
    $documents_json = json_encode($documents);

    // ✅ Room uploads
    list($living_room1,$living_room2) = uploadRoomFiles("living_room");
    list($kitchen1,$kitchen2)         = uploadRoomFiles("kitchen");
    list($bedroom1,$bedroom2)         = uploadRoomFiles("bedroom");
    list($bathroom1,$bathroom2)       = uploadRoomFiles("bathroom");
    list($pooja_hall1,$pooja_hall2)   = uploadRoomFiles("pooja_hall");

    // ✅ Insert query fixed (24 types for 24 values)
    $sql = "INSERT INTO properties 
      (user_id,category_id,type_id,property_name,property_address,description,
       beds,baths,sqft,parking,year_built,price,
       property_thumbnail,gallery_imgs,property_documents,
       living_room1,living_room2,kitchen1,kitchen2,
       bedroom1,bedroom2,bathroom1,bathroom2,pooja_hall1,pooja_hall2) 
      VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param(
    "iiisssiiiiidsssssssssssss",
    $user_id,$category_id,$type_id,
    $property_name,$property_address,$description,
    $beds,$baths,$sqft,$parking,$year_built,
    $price,$thumbnail,$gallery_json,$documents_json,
    $living_room1,$living_room2,
    $kitchen1,$kitchen2,
    $bedroom1,$bedroom2,
    $bathroom1,$bathroom2,
    $pooja_hall1,$pooja_hall2
);



} elseif(in_array($category_id,$logic2)) {
    // ✅ All fields required
    check_required(["property_name","property_address","ownership_details","amenities","sqft","acres","description","price"], $_POST);

    $ownership_details = clean($_POST['ownership_details']);
    $amenities = is_array($_POST['amenities']) ? json_encode($_POST['amenities']) : $_POST['amenities'];
    $sqft  = floatval($_POST['sqft']);
    $acres = floatval($_POST['acres']);
    $description = clean($_POST['description']);
    $price = floatval($_POST['price']);

    // ✅ Duplicate check
    $dupCheck = $conn->prepare("SELECT property_id FROM properties 
        WHERE LOWER(property_name)=? AND LOWER(property_address)=? AND sqft=? AND acres=? LIMIT 1");
    $pnLower = cleanLower($property_name);
    $paLower = cleanLower($property_address);
    $dupCheck->bind_param("ssdd",$pnLower,$paLower,$sqft,$acres);
    $dupCheck->execute(); $dupCheck->store_result();
    if ($dupCheck->num_rows > 0) { echo json_encode(["success"=>false,"msg"=>"Duplicate property exists"]); exit; }
    $dupCheck->close();

    // ✅ Uploads
    $thumbnail = uploadFile($_FILES['property_thumbnail'] ?? [], "uploads", ["jpg","jpeg","png"],5);
    $gallery=[];
    if(isset($_FILES['gallery_img'])) {
        foreach(normalizeFilesArray($_FILES['gallery_img']) as $file) {
            $up = uploadFile($file,"uploads",["jpg","jpeg","png"],10);
            if($up) $gallery[]=$up;
        }
    }
    $documents=[];
    if(isset($_FILES['property_documents'])) {
        foreach(normalizeFilesArray($_FILES['property_documents']) as $file) {
            $up = uploadFile($file,"uploads",["jpg","jpeg","png","pdf","doc","docx"],5);
            if($up) $documents[]=$up;
        }
    }

    $gallery_json   = json_encode($gallery);
    $documents_json = json_encode($documents);

    $sql = "INSERT INTO properties 
      (user_id,category_id,type_id,property_name,property_address,
       ownership_details,amenities,sqft,acres,
       property_thumbnail,gallery_imgs,property_documents,
       description,price) 
      VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param(
        "iiissssddssssd",
        $user_id,$category_id,$type_id,$property_name,$property_address,
        $ownership_details,$amenities,$sqft,$acres,$thumbnail,$gallery_json,
        $documents_json,$description,$price
    );

} else {
    echo json_encode(["success"=>false,"msg"=>"Invalid category"]); exit;
}

// ✅ Execute
if($stmt->execute()) {
    echo json_encode(["success"=>true,"msg"=>"Property added successfully","property_id"=>$stmt->insert_id]);
} else {
    echo json_encode(["success"=>false,"msg"=>$stmt->error]);
}

$stmt->close();
$conn->close();
