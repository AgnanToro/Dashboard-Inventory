<?php

namespace App\Http\Controllers;

use App\Models\SparePart;
use App\Models\Machine;
use App\Models\SparePartUsage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SparePartController extends Controller
{
    // API get spare parts dengan filter
    public function index(Request $request)
    {
        $query = SparePart::query();
        
        // Filter search
        if ($request->search) {
            $query->where(function($q) use ($request) {
                $q->where('part_code', 'like', '%'.$request->search.'%')
                  ->orWhere('part_name', 'like', '%'.$request->search.'%');
            });
        }
        
        // Filter kategori
        if ($request->category) {
            $query->where('category', $request->category);
        }
        
        // Filter status
        if ($request->status) {
            if ($request->status == 'critical') {
                $query->whereRaw('current_stock <= minimum_stock');
            } else {
                $query->whereRaw('current_stock > minimum_stock');
            }
        }
        
        $data = $query->get()->map(function($item) {
            return [
                'id' => $item->id,
                'part_code' => $item->part_code,
                'part_name' => $item->part_name,
                'current_stock' => $item->current_stock,
                'minimum_stock' => $item->minimum_stock,
                'status' => $item->current_stock <= $item->minimum_stock ? 'critical' : 'safe'
            ];
        });
        
        return response()->json(['data' => $data]);
    }
    
    // Get categories
    public function categories()
    {
        $categories = SparePart::select('category')->distinct()->pluck('category');
        return response()->json(['data' => $categories]);
    }
    public function machines()
    {
        $machines = Machine::select('id', 'machine_code', 'machine_name')->get();
        return response()->json(['data' => $machines]);
    }   
    // Export ke Excel XLS
    public function exportExcel(Request $request)
    {
        $query = SparePart::query();
        
        if ($request->search) {
            $query->where(function($q) use ($request) {
                $q->where('part_code', 'like', '%'.$request->search.'%')
                  ->orWhere('part_name', 'like', '%'.$request->search.'%');
            });
        }
        
        if ($request->category) {
            $query->where('category', $request->category);
        }
        
        if ($request->status) {
            if ($request->status == 'critical') {
                $query->whereRaw('current_stock <= minimum_stock');
            } else {
                $query->whereRaw('current_stock > minimum_stock');
            }
        }
        
        $data = $query->get();
        $filename = 'inventory_' . date('YmdHis') . '.xls';
        
        $html = '<table border="1">';
        $html .= '<tr><th>Part Code</th><th>Part Name</th><th>Category</th><th>Current Stock</th><th>Minimum Stock</th><th>Status</th></tr>';
        
        foreach ($data as $item) {
            $status = $item->current_stock <= $item->minimum_stock ? 'Kritis' : 'Aman';
            $html .= '<tr>';
            $html .= '<td>'.$item->part_code.'</td>';
            $html .= '<td>'.$item->part_name.'</td>';
            $html .= '<td>'.$item->category.'</td>';
            $html .= '<td>'.$item->current_stock.'</td>';
            $html .= '<td>'.$item->minimum_stock.'</td>';
            $html .= '<td>'.$status.'</td>';
            $html .= '</tr>';
        }
        
        $html .= '</table>';
        
        return response($html, 200)
            ->header('Content-Type', 'application/vnd.ms-excel')
            ->header('Content-Disposition', 'attachment; filename="'.$filename.'"')
            ->header('Pragma', 'no-cache')
            ->header('Expires', '0');
    }
    
    // Rekap penggunaan per mesin
    public function rekapPenggunaan(Request $request)
    {
        $query = SparePartUsage::with(['machine', 'sparePart']);
        
        if ($request->machine_id) {
            $query->where('machine_id', $request->machine_id);
        }
        
        if ($request->start_date) {
            $query->where('usage_date', '>=', $request->start_date);
        }
        
        if ($request->end_date) {
            $query->where('usage_date', '<=', $request->end_date);
        }
        
        $data = $query->orderBy('usage_date', 'desc')->get()->map(function($item) {
            return [
                'usage_date' => $item->usage_date,
                'machine_code' => $item->machine->machine_code,
                'machine_name' => $item->machine->machine_name,
                'part_code' => $item->sparePart->part_code,
                'part_name' => $item->sparePart->part_name,
                'quantity_used' => $item->quantity_used,
                'notes' => $item->notes,
                'recorded_by' => $item->recorded_by
            ];
        });
        
        return response()->json(['data' => $data]);
    }
}
