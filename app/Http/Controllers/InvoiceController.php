<?php

namespace App\Http\Controllers;

use App\Models\SalesOrder;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class InvoiceController extends Controller
{
    /**
     * Download the invoice for a specific sales order.
     *
     * @param  \App\Models\SalesOrder  $order
     * @return \Illuminate\Http\Response
     */
    public function download(SalesOrder $order)
    {
        // Load relationships to ensure all data is available for the invoice
        $order->load(['items.product']);

        $pdf = Pdf::loadView('invoices.invoice', compact('order'));

        $filename = 'Invoice-' . $order->order_id . '.pdf';

        return $pdf->download($filename);
    }
}
