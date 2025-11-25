<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Batch 1 SKUs (from CSV lines 2-62)
        $batch1Skus = [
            'A1', 'A2', 'A3', 'A4', 'A5', 'A6', 'A7', 'B1', 'A8', 'A9',
            'C1', 'D1', 'A10', 'E1', 'C2', 'F1', 'E2', 'G1', 'G2', 'H1',
            'B2', 'B3', 'B4', 'B5', 'D2', 'I1', 'H2', 'A11', 'J1', 'J2-BLACK&WHITE',
            'J3', 'J4', 'J5', 'J6', 'J7', 'J8', 'J9', 'J10', 'J11', 'J12',
            'J13', 'J14', 'J15', 'J16', 'J17', 'J18', 'J19', 'J20', 'B6', 'D3',
            'B7', 'K1', 'K2', 'D4', 'K3', 'L1', 'L2', 'L3', 'L4', 'L5',
            'L6', 'L7'
        ];

        // Batch 2 SKUs (from CSV lines 63-109)
        $batch2Skus = [
            'I2-USA', 'D5-BLACK', 'A12-PINK', 'B8-BLACK', 'A13-WHITE', 'A14-RED', 'J21-WHITE',
            'A15-BLACK', 'A16-BLUE', 'K4-YELLOW', 'A18-WHITE', 'B9-FLOWER', 'G3-BLUE',
            'K5-WHITE', 'A19-STAR', 'J22-BLACK', 'G4-PURPLE', 'L8-DENIM', 'K6-GRAY',
            'B10-WHITE', 'K7-WHITE', 'G5-YELLOW', 'A20-WHITE', 'B11-PINK', 'K8-POLO',
            'B12-WHITE', 'K9-PINK', 'J23-BROWN', 'F2-BLUE', 'J24-BLACK', 'A121-BROWN',
            'A21-WHITE', 'A22-GREEN', 'I3-BLACK', 'J24-BROWN', 'B13-WHITE', 'L9-BLUE',
            'G6-GREEN', 'H3-WHITE', 'F3-GRAY', 'J25-BROWN', 'L10-LEAF', 'J26-BLUE',
            'F4-BLACK', 'A23-RED', 'J27-BLACK'
        ];

        // Update batch 1 products
        DB::table('products')
            ->whereIn('sku', $batch1Skus)
            ->update(['batch' => '1']);

        // Update batch 2 products
        DB::table('products')
            ->whereIn('sku', $batch2Skus)
            ->update(['batch' => '2']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No need to reverse - batch numbers are data, not schema
    }
};
