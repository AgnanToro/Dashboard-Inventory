<?php

namespace App\Http\Controllers;

use App\Models\SparePart;
use App\Models\SparePartUsage;
use App\Models\StockHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;


class SparePartUsageController extends Controller
{
    /**
     * Record spare part usage
     * POST /api/spare-parts/usage/record
     */
    public function recordUsage(Request $request)
    {
        // Validasi input - Laravel akan auto return 422 dengan detail field error
        $validated = $request->validate([
            'machine_id'    => 'required|exists:machines,id',
            'spare_part_id' => 'required|exists:spare_parts,id',
            'quantity_used' => 'required|integer|min:1',
            'notes'         => 'required|string',
            'recorded_by'   => 'required|string'
        ]);

        // Set usage_date ke hari ini jika tidak dikirim
        $validated['usage_date'] = now();

        DB::beginTransaction();

        try {
            // 1. Catat penggunaan di spare_part_usage
            $usage = SparePartUsage::create($validated);

            // 2. Update stock di spare_parts
            $sparePart = SparePart::findOrFail($validated['spare_part_id']);
            $oldStock = $sparePart->current_stock;
            $sparePart->current_stock -= $validated['quantity_used'];
            $sparePart->save();

            // 3. Catat history di stock_history
            StockHistory::create([
                'spare_part_id'     => $sparePart->id,
                'old_stock'         => $oldStock,
                'new_stock'         => $sparePart->current_stock,
                'reason'            => 'usage',
                'quantity_changed'  => -$validated['quantity_used'],
                'changed_by'        => $validated['recorded_by'],
                'changed_date'      => now()
            ]);

            DB::commit();

            // Return success dengan status 201
            return response()->json([
                'status' => 'success',
                'data'   => $usage
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();

            // Return error dengan status 400 dan pesan yang jelas
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal mencatat penggunaan spare part: ' . $e->getMessage()
            ], 400);
        }
    }

    /**
     * Get spare parts list dengan filtering
     * GET /api/spare-parts
     */
    public function getSpareParts(Request $request)
    {
        $query = SparePart::query();

        // Filter by search (part_code atau part_name)
        if ($request->has('search') && $request->search != '') {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('part_code', 'like', "%{$search}%")
                  ->orWhere('part_name', 'like', "%{$search}%");
            });
        }

        // Filter by category
        if ($request->has('category') && $request->category != '') {
            $query->where('category', $request->category);
        }

        // Filter by status (safe/critical)
        if ($request->has('status') && $request->status != '') {
            if ($request->status == 'critical') {
                $query->whereRaw('current_stock <= minimum_stock');
            } elseif ($request->status == 'safe') {
                $query->whereRaw('current_stock > minimum_stock');
            }
        }

        $spareParts = $query->get()->map(function($part) {
            return [
                'id' => $part->id,
                'part_code' => $part->part_code,
                'part_name' => $part->part_name,
                'category' => $part->category,
                'current_stock' => $part->current_stock,
                'minimum_stock' => $part->minimum_stock,
                'status' => $part->current_stock <= $part->minimum_stock ? 'critical' : 'safe'
            ];
        });

        return response()->json([
            'status' => 'success',
            'data' => $spareParts
        ]);
    }

    /**
     * Get machines list
     */
    public function getMachines()
    {
        $machines = \App\Models\Machine::select('id', 'machine_code', 'machine_name')->get();
        return response()->json(['status' => 'success', 'data' => $machines]);
    }

    /**
     * Get categories list
     */
    public function getCategories()
    {
        $categories = SparePart::distinct()->pluck('category');
        return response()->json(['status' => 'success', 'data' => $categories]);
    }
}