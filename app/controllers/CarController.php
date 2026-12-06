<?php
class CarController extends Controller
{
    private const PER_PAGE = 9;

    public function index(): void
    {
        $filters = [
            'q' => mb_substr(Request::query('q'), 0, 80),
            'type' => in_array(Request::query('type'), Car::TYPES, true) ? Request::query('type') : '',
            'min' => is_numeric(Request::query('min')) ? Request::query('min') : '',
            'max' => is_numeric(Request::query('max')) ? Request::query('max') : '',
            'start' => '',
            'end' => '',
        ];
        $sort = array_key_exists(Request::query('sort'), Car::SORTS) ? Request::query('sort') : 'popular';

        // Dates only filter the list when they form a valid booking period.
        $dateError = null;
        $start = Request::query('start');
        $end = Request::query('end');
        if ($start !== '' || $end !== '') {
            $validator = (new Validator())->bookingDates($start, $end);
            if ($validator->passes()) {
                $filters['start'] = $start;
                $filters['end'] = $end;
            } else {
                $dateError = reset($validator->errors);
            }
        }

        $carModel = new Car();
        $pager = Paginator::fromRequest($carModel->countSearch($filters), self::PER_PAGE);
        $this->view('cars/index', [
            'title' => 'Our fleet',
            'metaDescription' => 'Browse every car we rent in Dhaka with daily prices. Filter by type, price and the dates you need.',
            'pageType' => 'marketing',
            'cars' => $carModel->search($filters, $sort, $pager->perPage, $pager->offset()),
            'pager' => $pager,
            'filters' => $filters + ['start_input' => $start, 'end_input' => $end],
            'sort' => $sort,
            'dateError' => $dateError,
            'typeCounts' => $carModel->typeCounts(),
        ]);
    }

    public function show(string $id): void
    {
        $car = (new Car())->find((int) $id);
        if (!$car) {
            $this->abort(404, 'That car is no longer in our fleet.');
        }
        $this->view('cars/show', [
            'title' => $car['name'] . ' ' . $car['model'],
            'metaDescription' => $car['name'] . ' (' . $car['type'] . ') for rent in Dhaka from ' . money($car['price_per_day']) . ' per day.',
            'pageType' => 'marketing',
            'car' => $car,
            'bookedRanges' => (new Order())->bookedRanges((int) $car['id']),
            'start' => Validator::parseDate(Request::query('start')) ? Request::query('start') : '',
            'end' => Validator::parseDate(Request::query('end')) ? Request::query('end') : '',
            'scripts' => ['booking'],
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
