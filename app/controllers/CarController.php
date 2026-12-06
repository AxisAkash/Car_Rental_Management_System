<?php
class CarController extends Controller
{
    public function index(): void
    {
        $type = $_GET['type'] ?? null;
        $search = trim($_GET['search'] ?? '');
        $carModel = new Car();
        $this->view('cars/index', [
            'title' => 'Browse Cars',
            'cars' => $carModel->all($type ?: null, $search ?: null),
            'types' => $carModel->distinctTypes(),
            'selectedType' => $type,
            'search' => $search,
        ]);
    }

    public function show(string $id): void
    {
        $car = (new Car())->find((int)$id);
        if (!$car) {
            $this->abort(404, 'That car is no longer in our fleet.');
        }
        $this->view('cars/show', [
            'title' => $car['name'],
            'car' => $car,
            'bookedRanges' => (new Order())->bookedRanges((int) $car['id']),
        ]);
    }

    /** GET /api/cars/{id}/booked-dates: upcoming booked ranges, end = return day (free again). */
    public function bookedDates(string $id): void
    {
        $car = (new Car())->find((int) $id);
        if (!$car) {
            $this->json(['success' => false, 'message' => 'Car not found.'], 404);
        }
        $this->json(['success' => true, 'ranges' => (new Order())->bookedRanges((int) $car['id'])]);
    }
}
