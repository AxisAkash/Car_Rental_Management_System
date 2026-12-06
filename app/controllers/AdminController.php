<?php
class AdminController extends Controller
{
    private function gate(): void { Auth::requireRole('admin'); }

    public function dashboard(): void
    {
        $this->gate();
        $orderModel = new Order();
        $this->view('admin/dashboard', [
            'title' => 'Admin Dashboard',
            'stats' => [
                'cars' => (new Car())->count(),
                'members' => (new User())->countMembers(),
                'orders' => $orderModel->count(),
                'blogs' => (new Blog())->count(),
                'revenue' => $orderModel->totalRevenue(),
            ],
            'statusCounts' => $orderModel->statusCounts(),
            'recentOrders' => $orderModel->allWithDetails(null, null, null),
        ]);
    }

    public function cars(): void
    {
        $this->gate();
        $this->view('admin/cars/index', ['title' => 'Manage Cars', 'cars' => (new Car())->all()]);
    }

    public function createCar(): void
    {
        $this->gate();
        $this->view('admin/cars/form', ['title' => 'Add Car', 'car' => null, 'errors' => [], 'action' => url('/admin/cars/store')]);
    }

    public function storeCar(): void
    {
        $this->gate();
        Csrf::requireValid();
        [$data, $errors] = $this->validateCar(true);
        if ($errors) {
            $this->view('admin/cars/form', ['title' => 'Add Car', 'car' => $data, 'errors' => $errors, 'action' => url('/admin/cars/store')]);
            return;
        }
        (new Car())->create($data);
        Session::flash('success', 'Car added successfully.');
        redirect('/admin/cars');
    }

    public function editCar(string $id): void
    {
        $this->gate();
        $car = (new Car())->find((int)$id);
        if (!$car) { redirect('/admin/cars'); }
        $this->view('admin/cars/form', ['title' => 'Edit Car', 'car' => $car, 'errors' => [], 'action' => url('/admin/cars/' . $id . '/update')]);
    }

    public function updateCar(string $id): void
    {
        $this->gate();
        Csrf::requireValid();
        $carModel = new Car();
        $current = $carModel->find((int)$id);
        if (!$current) { redirect('/admin/cars'); }
        [$data, $errors] = $this->validateCar(false, $current);
        if ($errors) {
            $this->view('admin/cars/form', ['title' => 'Edit Car', 'car' => array_merge($current, $data), 'errors' => $errors, 'action' => url('/admin/cars/' . $id . '/update')]);
            return;
        }
        if (!empty($data['image_path'])) {
            Upload::delete($current['image_path']);
        }
        $carModel->update((int)$id, $data);
        Session::flash('success', 'Car updated successfully.');
        redirect('/admin/cars');
    }

    public function deleteCar(string $id): void
    {
        $this->gate();
        Csrf::requireValid();
        Auth::denyInDemo('/admin/cars');
        $carModel = new Car();
        $car = $carModel->find((int)$id);
        if (!$car) {
            Session::flash('error', 'Car not found.');
            redirect('/admin/cars');
        }
        if ($carModel->hasOrders((int)$id)) {
            Session::flash('error', 'This car has order history. Mark it unavailable instead of deleting to preserve data integrity.');
            redirect('/admin/cars');
        }
        $carModel->delete((int)$id);
        Upload::delete($car['image_path']);
        Session::flash('success', 'Car deleted successfully.');
        redirect('/admin/cars');
    }

    public function members(): void
    {
        $this->gate();
        $this->view('admin/members/index', ['title' => 'Manage Members', 'members' => (new User())->allMembers()]);
    }

    public function deleteMember(string $id): void
    {
        $this->gate();
        Csrf::requireValid();
        Auth::denyInDemo('/admin/members');
        (new User())->deleteMember((int)$id);
        if ($this->isAjax()) {
            $this->json(['success' => true, 'message' => 'Member deleted successfully.']);
        }
        Session::flash('success', 'Member deleted successfully.');
        redirect('/admin/members');
    }

    public function orders(): void
    {
        $this->gate();
        $status = $_GET['status'] ?? null;
        $from = $_GET['from'] ?? null;
        $to = $_GET['to'] ?? null;
        if (!in_array($status, Order::STATUSES, true)) { $status = null; }
        $this->view('admin/orders/index', [
            'title' => 'Order History',
            'orders' => (new Order())->allWithDetails($status, $from ?: null, $to ?: null),
            'status' => $status,
            'from' => $from,
            'to' => $to,
        ]);
    }

    public function updateOrderStatus(string $id): void
    {
        $this->gate();
        Csrf::requireValid();
        Auth::denyInDemo('/admin/orders');
        $status = $_POST['status'] ?? '';
        if (!in_array($status, Order::STATUSES, true)) {
            $this->json(['success' => false, 'message' => 'Invalid status.'], 422);
        }
        (new Order())->updateStatus((int)$id, $status);
        $this->json(['success' => true, 'message' => 'Order status updated.']);
    }

    private function validateCar(bool $imageRequired, ?array $current = null): array
    {
        $data = [
            'name' => trim($_POST['name'] ?? ''),
            'model' => trim($_POST['model'] ?? ''),
            'type' => $_POST['type'] ?? '',
            'price_per_day' => $_POST['price_per_day'] ?? '',
            'availability_status' => $_POST['availability_status'] ?? 'available',
            'description' => trim($_POST['description'] ?? ''),
        ];
        $validator = new Validator();
        $validator->required('name', $data['name'], 'Car name')
            ->required('model', $data['model'], 'Model')
            ->in('type', $data['type'], Car::TYPES, 'Car type')
            ->positiveNumber('price_per_day', $data['price_per_day'], 'Price per day')
            ->in('availability_status', $data['availability_status'], Car::STATUSES, 'Availability status')
            ->required('description', $data['description'], 'Description');
        try {
            $imagePath = Upload::image($_FILES['image'] ?? [], 'cars', $imageRequired);
            if ($imagePath) { $data['image_path'] = $imagePath; }
        } catch (Throwable $e) {
            $validator->errors['image'] = $e->getMessage();
        }
        return [$data, $validator->errors];
    }
}
