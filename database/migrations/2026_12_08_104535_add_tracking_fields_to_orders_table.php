<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'tracking_number')) {
                $table->string('tracking_number')->nullable();
            }

            if (! Schema::hasColumn('orders', 'delivery_status')) {
                $table->string('delivery_status')->default('Order Placed');
            }

            if (! Schema::hasColumn('orders', 'current_location')) {
                $table->string('current_location')->nullable();
            }
        });

        if (! Schema::hasTable('order_tracking_events')) {
            Schema::create('order_tracking_events', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('order_id')->constrained()->cascadeOnDelete();
                $table->string('status');
                $table->string('location');
                $table->text('description')->nullable();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->index(['order_id', 'created_at']);
            });
        }

        $this->backfillTrackingNumbers();
        $this->backfillCurrentLocations();
        $this->backfillTrackingEvents();

        if (! Schema::hasIndex('orders', 'orders_tracking_number_unique', 'unique')) {
            Schema::table('orders', function (Blueprint $table): void {
                $table->string('tracking_number')->nullable(false)->change();
                $table->unique('tracking_number', 'orders_tracking_number_unique');
            });
        } elseif (Schema::getColumnType('orders', 'tracking_number') === 'string') {
            Schema::table('orders', function (Blueprint $table): void {
                $table->string('tracking_number')->nullable(false)->change();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('order_tracking_events');

        if (Schema::hasIndex('orders', 'orders_tracking_number_unique', 'unique')) {
            Schema::table('orders', function (Blueprint $table): void {
                $table->dropUnique('orders_tracking_number_unique');
            });
        }

        $columns = array_values(array_filter(
            ['tracking_number', 'delivery_status', 'current_location'],
            static fn (string $column): bool => Schema::hasColumn('orders', $column),
        ));

        if ($columns !== []) {
            Schema::table('orders', function (Blueprint $table) use ($columns): void {
                $table->dropColumn($columns);
            });
        }
    }

    private function backfillTrackingNumbers(): void
    {
        DB::table('orders')
            ->where(function ($query): void {
                $query->whereNull('tracking_number')->orWhere('tracking_number', '');
            })
            ->orderBy('id')
            ->chunkById(100, function ($orders): void {
                foreach ($orders as $order) {
                    $createdAt = $order->created_at ? strtotime((string) $order->created_at) : time();
                    do {
                        $trackingNumber = sprintf(
                            'HC-%s-%s',
                            date('Y', $createdAt),
                            Str::upper(Str::random(6)),
                        );
                    } while (DB::table('orders')->where('tracking_number', $trackingNumber)->exists());

                    DB::table('orders')
                        ->where('id', $order->id)
                        ->update(['tracking_number' => $trackingNumber]);
                }
            });
    }

    private function backfillCurrentLocations(): void
    {
        DB::table('orders')
            ->whereNull('delivery_status')
            ->update(['delivery_status' => 'Order Placed']);

        DB::table('orders')
            ->whereNull('current_location')
            ->update(['current_location' => 'Order Processing Center']);
    }

    private function backfillTrackingEvents(): void
    {
        DB::table('orders')
            ->whereNotExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('order_tracking_events')
                    ->whereColumn('order_tracking_events.order_id', 'orders.id');
            })
            ->orderBy('id')
            ->chunkById(100, function ($orders): void {
                foreach ($orders as $order) {
                    $createdAt = $order->created_at ?? now();

                    DB::table('order_tracking_events')->insert([
                        'order_id' => $order->id,
                        'status' => $order->delivery_status,
                        'location' => $order->current_location,
                        'description' => 'Tracking initialized for this order.',
                        'updated_by' => null,
                        'created_at' => $createdAt,
                        'updated_at' => $createdAt,
                    ]);
                }
            });
    }
};
