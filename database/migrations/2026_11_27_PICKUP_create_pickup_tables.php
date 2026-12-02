<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Weboldalnet\WebshopAiDefault\Support\WebshopConnection;

/**
 * webshop-pickup (2026-11-27): átvételi helyek, naptár-kivételek, előrendelési idő és kapacitás termékenként /
 * kategóriánként, foglalások. A webshop kapcsolatán (WebshopConnection), mint a webshop többi táblája.
 * PostgreSQL 9.4-en is fut: nincs `IF NOT EXISTS`, a táblák létét a Schema ellenőrzi.
 */
return new class extends Migration
{
    public function up(): void
    {
        $schema = WebshopConnection::schema();

        if (!$schema->hasTable('webshop_pickup_locations')) {
            $schema->create('webshop_pickup_locations', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                // a landolóról érkező előválasztás kulcsa (?atvetel=diosgyor)
                $table->string('slug')->unique();
                $table->string('address')->nullable();
                $table->string('phone', 50)->nullable();
                // hét napjai (1 = hétfő … 7 = vasárnap) => {open, close} vagy null (zárva)
                $table->json('opening_hours')->nullable();
                // idősávok: [{from: "09:00", to: "11:00"}, …]
                $table->json('slots')->nullable();
                // napi kapacitás egységben (üres = a beállítás alapértéke)
                $table->unsignedInteger('daily_capacity')->nullable();
                // idősávonként legfeljebb ennyi rendelés (üres = nincs korlát)
                $table->unsignedInteger('slot_capacity')->nullable();
                $table->text('note')->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (!$schema->hasTable('webshop_pickup_days')) {
            $schema->create('webshop_pickup_days', function (Blueprint $table) {
                $table->id();
                // üres = minden átvételi hely
                $table->foreignId('location_id')->nullable()->constrained('webshop_pickup_locations')->cascadeOnDelete();
                $table->date('date');
                // aznap nincs átvétel
                $table->boolean('is_closed')->default(false);
                // az elkészítési idő számításához: munkanap-e (null = a naptár szerint; áthelyezett munkanap / szünnap)
                $table->boolean('is_working_day')->nullable();
                // a napi kapacitás felülírása
                $table->unsignedInteger('capacity')->nullable();
                $table->string('note')->nullable();
                $table->timestamps();
                $table->index(['date', 'location_id']);
            });
        }

        if (!$schema->hasTable('webshop_pickup_item_settings')) {
            $schema->create('webshop_pickup_item_settings', function (Blueprint $table) {
                $table->id();
                // product | category
                $table->string('scope', 20);
                $table->unsignedBigInteger('scope_id');
                // elkészítési idő munkanapban (a beállítás alapértéke a minimum)
                $table->unsignedInteger('lead_days')->nullable();
                // kapacitás-egység darabonként (torta 1, pogácsa 0)
                $table->decimal('capacity_units', 6, 2)->nullable();
                $table->timestamps();
                $table->unique(['scope', 'scope_id']);
            });
        }

        if (!$schema->hasTable('webshop_pickup_reservations')) {
            $schema->create('webshop_pickup_reservations', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('order_id')->unique();
                $table->foreignId('location_id')->constrained('webshop_pickup_locations');
                $table->date('pickup_date');
                // „09:00-11:00”
                $table->string('slot', 20);
                $table->decimal('units', 8, 2)->default(0);
                // active | released
                $table->string('status', 20)->default('active');
                $table->timestamps();
                $table->index(['location_id', 'pickup_date', 'status']);
            });
        }
    }

    public function down(): void
    {
        $schema = WebshopConnection::schema();
        $schema->dropIfExists('webshop_pickup_reservations');
        $schema->dropIfExists('webshop_pickup_item_settings');
        $schema->dropIfExists('webshop_pickup_days');
        $schema->dropIfExists('webshop_pickup_locations');
    }
};
