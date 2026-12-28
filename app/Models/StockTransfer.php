<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A request to move some stock of one product from one branch to another. */
class StockTransfer extends Model
{
    protected $table = 'tbl_stock_transfers';

    protected $fillable = [
        'reference_no', 'product_id', 'quantity', 'from_branch_id', 'to_branch_id', 'to_warehouse_id',
        'status', 'requested_by', 'decided_by', 'note', 'decision_note', 'decided_at',
    ];

    protected $casts = ['decided_at' => 'datetime'];

    public const PENDING = 'pending';

    public const COMPLETED = 'completed';

    public const REJECTED = 'rejected';

    public const CANCELLED = 'cancelled';

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function fromBranch()
    {
        return $this->belongsTo(Branch::class, 'from_branch_id');
    }

    public function toBranch()
    {
        return $this->belongsTo(Branch::class, 'to_branch_id');
    }

    public function toWarehouse()
    {
        return $this->belongsTo(Warehouse::class, 'to_warehouse_id');
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function decider()
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function isPending(): bool
    {
        return $this->status === self::PENDING;
    }

    /** The admin, or a person of the branch that has to GIVE the stock, may approve / reject. */
    public function canBeDecidedBy(User $user): bool
    {
        return $this->isPending()
            && ($user->isAdmin() || ((int) $user->branch_id > 0 && (int) $user->branch_id === (int) $this->from_branch_id));
    }

    public function canBeCancelledBy(User $user): bool
    {
        return $this->isPending()
            && ($user->isAdmin() || (int) $this->requested_by === (int) $user->id);
    }

    /** Requests that wait for the branch of this user to answer (shown as a number in the menu). */
    public static function waitingFor(User $user): int
    {
        $q = static::where('status', self::PENDING);

        if (! $user->isAdmin()) {
            if (! $user->branch_id) {
                return 0;
            }
            $q->where('from_branch_id', $user->branch_id);
        }

        return $q->count();
    }

    /** TRF-0001, TRF-0002 ... */
    public static function nextReferenceNo(): string
    {
        $max = static::selectRaw("MAX(CAST(SUBSTRING(reference_no FROM '([0-9]+)$') AS INTEGER)) AS max_no")->value('max_no');

        return 'TRF-'.str_pad(((int) $max) + 1, 4, '0', STR_PAD_LEFT);
    }
}
