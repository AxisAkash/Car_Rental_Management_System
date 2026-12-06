<?php
class AdminController extends Controller
{
    private const PER_PAGE = 15;

    private function gate(): void
    {
        Auth::requireRole('admin');
    }

    private function render(string $view, array $data): void
    {
        $data['scripts'] = $data['scripts'] ?? ['admin'];
        $this->view($view, $data, 'layouts/admin');
    }

    public function dashboard(): void
    {
        $this->gate();
        $orders = new Order();
        $cars = new Car();
        $today = date('Y-m-d');
        $monthStart = date('Y-m-01');

        $this->render('admin/dashboard', [
            'title' => 'Dashboard',
            'kpis' => [
                'fleet' => $cars->count(),
                'availableToday' => $cars->countAvailableOn($today),
                'activeRentals' => $orders->countActiveOn($today),
                'pending' => $orders->pendingPayments(),
                'revenueMonth' => $orders->revenueBetween($monthStart, date('Y-m-d', strtotime($monthStart . ' +1 month'))),
            ],
            'series' => $orders->monthlySeries(6),
            'scripts' => ['chart', 'admin'],
            'recentOrders' => $orders->recent(6),
        ]);
    }

    // ----- Cars -------------------------------------------------------------

    public function cars(): void
    {
        $this->gate();
        $filters = [
            'q' => mb_substr(Request::query('q'), 0, 80),
            'type' => in_array(Request::query('type'), Car::TYPES, true) ? Request::query('type') : '',
            'status' => in_array(Request::query('status'), Car::STATUSES, true) ? Request::query('status') : '',
        ];
        $sort = in_array(Request::query('sort'), ['name', 'price_asc', 'price_desc', 'newest', 'popular'], true) ? Request::query('sort') : 'newest';
        $carModel = new Car();
        $pager = Paginator::fromRequest($carModel->countSearch($filters), self::PER_PAGE);

        $this->render('admin/cars/index', [
            'title' => 'Cars',
            'cars' => $carModel->search($filters, $sort, $pager->perPage, $pager->offset()),
            'pager' => $pager,
            'filters' => $filters,
            'sort' => $sort,
        ]);
    }

    public function createCar(): void
    {
        $this->gate();
        $this->render('admin/cars/form', ['title' => 'Add car', 'car' => null, 'errors' => [], 'action' => url('/admin/cars/store')]);
    }

    public function storeCar(): void
    {
        $this->gate();
        Csrf::requireValid();
        [$data, $errors, $image] = $this->validateCar(true);
        if ($errors) {
            http_response_code(422);
            $this->render('admin/cars/form', ['title' => 'Add car', 'car' => $data, 'errors' => $errors, 'action' => url('/admin/cars/store')]);
            return;
        }
        $data['image_path'] = Upload::store($image, 'cars');
        (new Car())->create($data);
        Session::flash('success', $data['name'] . ' was added to the fleet.');
        redirect('/admin/cars');
    }

    public function editCar(string $id): void
    {
        $this->gate();
        $car = $this->findCarOr404($id);
        $this->render('admin/cars/form', ['title' => 'Edit ' . $car['name'], 'car' => $car, 'errors' => [], 'action' => url('/admin/cars/' . $car['id'] . '/update')]);
    }

    public function updateCar(string $id): void
    {
        $this->gate();
        Csrf::requireValid();
        $current = $this->findCarOr404($id);

        [$data, $errors, $image] = $this->validateCar(false);
        if ($errors) {
            http_response_code(422);
            $this->render('admin/cars/form', ['title' => 'Edit ' . $current['name'], 'car' => array_merge($current, $data), 'errors' => $errors, 'action' => url('/admin/cars/' . $current['id'] . '/update')]);
            return;
        }

        // Save the new image only now that everything is valid, and remove the old one
        // only after the database points at the new file.
        if ($image) {
            $data['image_path'] = Upload::store($image, 'cars');
        }
        (new Car())->update((int) $current['id'], $data);
        if ($image) {
            Upload::delete($current['image_path']);
        }
        Session::flash('success', 'Changes to ' . $data['name'] . ' were saved.');
        redirect('/admin/cars');
    }

    public function deleteCar(string $id): void
    {
        $this->gate();
        Csrf::requireValid();
        Auth::denyInDemo('/admin/cars');
        $carModel = new Car();
        $car = $this->findCarOr404($id);
        if ($carModel->hasOrders((int) $car['id'])) {
            Session::flash('error', $car['name'] . ' has bookings, so it cannot be deleted. Mark it unavailable instead.');
            redirect('/admin/cars');
        }
        $carModel->delete((int) $car['id']);
        Upload::delete($car['image_path']);
        Session::flash('success', $car['name'] . ' was deleted.');
        redirect('/admin/cars');
    }

    private function findCarOr404(string $id): array
    {
        $car = (new Car())->find((int) $id);
        if (!$car) {
            $this->abort(404, 'That car does not exist.');
        }
        return $car;
    }

    /** @return array{0:array,1:array,2:?array} [data, errors, checked image] */
    private function validateCar(bool $imageRequired): array
    {
        $data = [
            'name' => trim(Request::input('name')),
            'model' => trim(Request::input('model')),
            'type' => Request::input('type'),
            'price_per_day' => trim(Request::input('price_per_day')),
            'availability_status' => Request::input('availability_status', 'available'),
            'description' => trim(Request::input('description')),
        ];
        $validator = (new Validator())
            ->required('name', $data['name'], 'Car name')->max('name', $data['name'], 150, 'Car name')
            ->required('model', $data['model'], 'Model')->max('model', $data['model'], 120, 'Model')
            ->in('type', $data['type'], Car::TYPES, 'Car type')
            ->positiveNumber('price_per_day', $data['price_per_day'], 'Price per day', Validator::MAX_PRICE_PER_DAY)
            ->in('availability_status', $data['availability_status'], Car::STATUSES, 'Availability')
            ->required('description', $data['description'], 'Description')->max('description', $data['description'], 2000, 'Description');

        $image = null;
        try {
            $image = Upload::validate($_FILES['image'] ?? [], $imageRequired);
        } catch (InvalidArgumentException $e) {
            $validator->errors['image'] = $e->getMessage();
        }
        return [$data, $validator->errors, $image];
    }

    // ----- Members ----------------------------------------------------------

    public function members(): void
    {
        $this->gate();
        $filters = [
            'q' => mb_substr(Request::query('q'), 0, 80),
            'status' => in_array(Request::query('status'), ['active', 'inactive'], true) ? Request::query('status') : '',
        ];
        $sort = array_key_exists(Request::query('sort'), User::MEMBER_SORTS) ? Request::query('sort') : 'newest';
        $users = new User();
        $pager = Paginator::fromRequest($users->countMembers($filters), self::PER_PAGE);

        $this->render('admin/members/index', [
            'title' => 'Members',
            'members' => $users->searchMembers($filters, $sort, $pager->perPage, $pager->offset()),
            'pager' => $pager,
            'filters' => $filters,
            'sort' => $sort,
        ]);
    }

    /** Members are deactivated, not deleted, so their orders and payments stay on record. */
    public function deactivateMember(string $id): void
    {
        $this->setMemberActive($id, false);
    }

    public function activateMember(string $id): void
    {
        $this->setMemberActive($id, true);
    }

    private function setMemberActive(string $id, bool $active): void
    {
        $this->gate();
        Csrf::requireValid();
        if (!$active) {
            Auth::denyInDemo('/admin/members');
        }
        $users = new User();
        $member = $users->find((int) $id);
        if (!$member || $member['role'] !== 'member') {
            $this->abort(404, 'Member not found.');
        }
        $changed = $users->setActive((int) $member['id'], $active);
        if ($changed && !$active) {
            $users->deleteAllRememberTokens((int) $member['id']);
        }
        $message = $active ? $member['name'] . ' can log in again.' : $member['name'] . ' was deactivated and can no longer log in.';
        if ($this->isAjax()) {
            $this->json(['success' => true, 'message' => $message, 'active' => $active]);
        }
        Session::flash('success', $message);
        redirect_back('/admin/members');
    }

    /** Admins are created here by another admin (or with database/create-admin.php), never by public sign-up. */
    public function createAdmin(): void
    {
        $this->gate();
        $this->render('admin/members/create-admin', ['title' => 'Add an admin', 'errors' => [], 'old' => []]);
    }

    public function storeAdmin(): void
    {
        $this->gate();
        Csrf::requireValid();
        Auth::denyInDemo('/admin/members');

        $data = [
            'name' => trim(Request::input('name')),
            'email' => strtolower(trim(Request::input('email'))),
            'phone' => trim(Request::input('phone')),
            'address' => trim(Request::input('address', BRAND_ADDRESS)),
            'password' => Request::input('password'),
        ];
        $users = new User();
        $validator = (new Validator())->userDetails($data)->password('password', $data['password']);
        if ($data['email'] !== '' && $users->findByEmail($data['email'])) {
            $validator->errors['email'] ??= 'A user with this email already exists.';
        }
        if (!$validator->passes()) {
            http_response_code(422);
            $this->render('admin/members/create-admin', ['title' => 'Add an admin', 'errors' => $validator->errors, 'old' => $data]);
            return;
        }
        $users->createAdmin($data);
        Session::flash('success', $data['name'] . ' is now an admin.');
        redirect('/admin/members');
    }

    // ----- Orders -----------------------------------------------------------

    public function orders(): void
    {
        $this->gate();
        $filters = [
            'q' => mb_substr(Request::query('q'), 0, 80),
            'status' => in_array(Request::query('status'), Order::STATUSES, true) ? Request::query('status') : '',
            'from' => Validator::parseDate(Request::query('from')) ? Request::query('from') : '',
            'to' => Validator::parseDate(Request::query('to')) ? Request::query('to') : '',
            'user_id' => ctype_digit(Request::query('member')) ? Request::query('member') : '',
        ];
        $sort = array_key_exists(Request::query('sort'), Order::SORTS) ? Request::query('sort') : 'newest';
        $orderModel = new Order();
        $pager = Paginator::fromRequest($orderModel->countSearch($filters), self::PER_PAGE);
        $orders = $orderModel->search($filters, $sort, $pager->perPage, $pager->offset());

        // One query for all payment flags instead of one per row.
        $paid = $orderModel->idsWithPayment(array_map(fn ($o) => (int) $o['id'], $orders));
        foreach ($orders as &$order) {
            $order['next_statuses'] = OrderStatusPolicy::nextStatuses($order['status'], in_array((int) $order['id'], $paid, true));
        }
        unset($order);

        $this->render('admin/orders/index', [
            'title' => 'Orders',
            'orders' => $orders,
            'pager' => $pager,
            'filters' => $filters,
            'sort' => $sort,
        ]);
    }

    public function showOrder(string $id): void
    {
        $this->gate();
        $orderModel = new Order();
        $order = $orderModel->findWithDetails((int) $id);
        if (!$order) {
            $this->abort(404, 'That order does not exist.');
        }
        $payments = (new Payment())->forOrder((int) $order['id']);
        $this->render('admin/orders/show', [
            'title' => 'Order #' . $order['id'],
            'order' => $order,
            'payments' => $payments,
            'history' => $orderModel->history((int) $order['id']),
            'nextStatuses' => OrderStatusPolicy::nextStatuses($order['status'], $payments !== []),
        ]);
    }

    public function updateOrderStatus(string $id): void
    {
        $this->gate();
        Csrf::requireValid();
        Auth::denyInDemo('/admin/orders');

        $orders = new Order();
        $order = $orders->find((int) $id);
        if (!$order) {
            $this->json(['success' => false, 'message' => 'Order not found.'], 404);
        }
        $to = Request::input('status');
        $hasPayment = (new Payment())->existsForOrder((int) $order['id']);

        if (!OrderStatusPolicy::canTransition($order['status'], $to, $hasPayment)) {
            $this->json(['success' => false, 'message' => sprintf(
                'An order that is "%s" cannot be changed to "%s".',
                OrderStatusPolicy::label($order['status']),
                OrderStatusPolicy::label($to)
            )], 422);
        }
        if (!$orders->transition((int) $order['id'], $order['status'], $to)) {
            $this->json(['success' => false, 'message' => 'Someone else changed this order a moment ago. Reload to see its current status.'], 409);
        }

        $orders->addHistory((int) $order['id'], $order['status'], $to, Auth::id(), 'Changed by admin');
        $next = OrderStatusPolicy::nextStatuses($to, $hasPayment);
        $this->json([
            'success' => true,
            'message' => 'Order #' . $order['id'] . ' is now ' . strtolower(OrderStatusPolicy::label($to)) . '.',
            'status' => $to,
            'label' => OrderStatusPolicy::label($to),
            'next' => array_map(fn ($s) => ['value' => $s, 'label' => OrderStatusPolicy::label($s)], $next),
            'badge' => View::capture('partials/status-badge', ['status' => $to]),
        ]);
    }
}
