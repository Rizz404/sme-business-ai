<?php

namespace App\Modules\Booking\Actions;

use App\Models\Booking;
use App\Models\SlotInventory;
use Illuminate\Validation\ValidationException;

/**
 * Confirms or cancels a booking request. Cancelling gives the held slot
 * back to the inventory, once.
 */
class ChangeBookingStatus
{
    public function handle(Booking $booking, string $status): Booking
    {
        // Its slot was given back on cancel; reopening would hold nothing and let the slot be sold twice.
        if ($booking->status === Booking::STATUS_CANCELLED && $status !== Booking::STATUS_CANCELLED) {
            throw ValidationException::withMessages(['status' => 'A cancelled booking cannot be reopened. Create a new request to check capacity again.']);
        }

        if ($status === Booking::STATUS_CANCELLED && $booking->status !== Booking::STATUS_CANCELLED) {
            $this->releaseUnit($booking);
        }

        $booking->update(['status' => $status]);

        return $booking;
    }

    /**
     * Gives the slot held by a booking back to the inventory.
     */
    public function releaseUnit(Booking $booking): void
    {
        SlotInventory::where('service_area_id', $booking->service_area_id)
            ->whereDate('booking_date', $booking->booking_date->toDateString())
            ->where('time_slot', $booking->time_slot)
            ->decrement('reserved_units');
    }
}
