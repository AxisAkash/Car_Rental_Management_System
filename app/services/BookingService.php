<?php
/**
 * Pricing and creating bookings.
 *
 * The important part is create(): two members clicking "Book" for the same car and
 * dates at the same moment must not both succeed. Inside one transaction we
 *   1. lock the car row (SELECT ... FOR UPDATE), so bookings for one car queue up,
 *   2. check for overlapping non-cancelled orders,
 *   3. insert the order,
 * and commit. The second request waits at step 1, then sees the first booking at step 2.
 */
class BookingService
{
    private PDO $db;
    private Order $orders;
    private Car $cars;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::pdo();
        $this->orders = new Order($this->db);
        $this->cars = new Car($this->db);
    }

    /** Rental days between pick-up and return (the return day is not charged). */
    public static function daysBetween(string $start, string $end): int
    {
        $startDate = Validator::parseDate($start);
        $endDate = Validator::parseDate($end);
        if ($startDate === null || $endDate === null || $endDate <= $startDate) {
            throw new InvalidArgumentException('The return date must be a valid date after the pick-up date.');
        }
        return $startDate->diff($endDate)->days;
    }

    public static function total(int $days, float|string $pricePerDay): float
    {
        return round($days * (float) $pricePerDay, 2);
    }

    /** @return array{days:int,total:float} */
    public static function quote(array $car, string $start, string $end): array
    {
        $days = self::daysBetween($start, $end);
        return ['days' => $days, 'total' => self::total($days, $car['price_per_day'])];
    }

    public function isAvailable(int $carId, string $start, string $end): bool
    {
        return !$this->orders->hasOverlap($carId, $start, $end);
    }

    /**
     * Create a pending order. Dates must already be validated (Validator::bookingDates).
     *
     * @throws DomainException when the car is unavailable or the dates are taken
     */
    public function create(int $userId, int $carId, string $start, string $end): int
    {
        $this->db->beginTransaction();
        try {
            $car = $this->cars->findForUpdate($carId);
            if (!$car || $car['availability_status'] !== 'available') {
                throw new DomainException('This car is not available for booking right now.');
            }
            if ($this->orders->hasOverlap($carId, $start, $end, true)) {
                throw new DomainException('Sorry, this car is already booked for some of those dates. Please pick other dates.');
            }

            $quote = self::quote($car, $start, $end);
            $orderId = $this->orders->create($userId, $carId, $start, $end, $quote['total']);
            $this->orders->addHistory($orderId, null, OrderStatusPolicy::PENDING, $userId, 'Order placed');

            $this->db->commit();
            return $orderId;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}
