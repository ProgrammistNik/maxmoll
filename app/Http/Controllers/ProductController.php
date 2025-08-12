<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Warehouse;
use GuzzleHttp\Handler\Proxy;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    // Возврат списка продуктов с их складами и количеством на каждом складе
    public function index(){
        $products = Product::select('id', 'name')
        ->with(['warehouses' => function($query){
            $query->select('warehouses.id', 'warehouses.name');
        }])->get();
        
        $response = $products->map(function ($product){
            return[
                'id' => $product->id,
                'name' => $product->name,
                
                'warehouse' => $product->warehouses->map(function ($warehouse){
                    return [
                        'name' => $warehouse->name,
                        'count' => $warehouse->pivot->stock,
                    ];
                })    
            ];
        });

        return response()->json($response);
    }
}
