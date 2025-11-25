<?php

namespace App\Http\Controllers;

use App\Models\StockMovement;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\StockMovementsExport;

class StockMovementController extends Controller
{
    public function export(Request $request)
    {
        // Using Laravel Excel package (make sure it's installed via composer require maatwebsite/excel)
        return Excel::download(new StockMovementsExport, 'stock-movements.xlsx');
    }
}
