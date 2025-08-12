<?php

namespace App\Http\Controllers;

use App\Models\Warehouse;
use Illuminate\Http\Request;

class WarehouseController extends Controller
{
    // Возврат списка складов
    public function index(){
        $warehouses = Warehouse::get('name');

        return response()->json($warehouses);
    }
}
