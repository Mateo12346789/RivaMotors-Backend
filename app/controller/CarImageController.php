<?php
// Photos of a car. Salesmen only change photos of their own cars, admins of every car (see ownedCar()).
class CarImageController extends Controller{
    // GET /api/v1/cars/{id}/images.json, with the ids needed to delete a photo
    public function index($id){
        $car = $this->ownedCar($id);
        $this->respond(['data' => $this->images($car['id'])]);
    }

    // POST /api/v1/cars/{id}/images as form-data: image=<file>, is_primary=1 (optional)
    public function upload($id){
        $car = $this->ownedCar($id);
        $file = $_FILES['image'] ?? null;
        if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
            $this->invalid('image', "Field 'image' must be an uploaded file.");
        }
        if ($file['size'] > 5 * 1024 * 1024) {
            $this->invalid('image', 'The image must be smaller than 5 MB.');
        }
        // check the real file content, not the name the user sent
        $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        $type = mime_content_type($file['tmp_name']);
        if (!isset($extensions[$type])) {
            $this->invalid('image', 'The image must be a jpg, png or webp.');
        }

        $path = 'public/uploads/' . bin2hex(random_bytes(8)) . '.' . $extensions[$type];
        if (!move_uploaded_file($file['tmp_name'], $path)) {
            $this->fail('server_error', 'Could not save the image.', 500);
        }
        $carModel = new CarModel();
        // the first photo of a car is always the main one
        $isPrimary = filter_var($_POST['is_primary'] ?? false, FILTER_VALIDATE_BOOLEAN) || !$carModel->images($car['id']);
        $carModel->addImage($car['id'], $path, $isPrimary);
        $this->respond(['data' => $this->images($car['id'])], 201);
    }

    // POST /api/v1/images/{id}/delete, {id} is the photo's id
    public function delete($id){
        $carModel = new CarModel();
        $image = $carModel->findImage($id);
        if (!$image) {
            $this->fail('not_found', 'Image not found.', 404);
        }
        $this->ownedCar($image['car_id']);
        $carModel->deleteImage($image['id']);
        @unlink($image['image_url']);
        $this->respond(['data' => ['message' => 'Image deleted.']]);
    }

    private function images($carId){
        $images = [];
        foreach ((new CarModel())->images($carId) as $image) {
            $images[] = ['id' => (int) $image['id'], 'url' => $this->imageUrl($image['image_url']), 'is_primary' => (bool) $image['is_primary']];
        }
        return $images;
    }
}
