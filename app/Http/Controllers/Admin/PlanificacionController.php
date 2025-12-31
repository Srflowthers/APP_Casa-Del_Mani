<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Planificacion;

class PlanificacionController extends Controller
{
    public function index()
    {
        $planificaciones = Planificacion::orderBy('plan_id', 'desc')->get();
        return view('admin.planificaciones.index', compact('planificaciones'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'plan_nombre' => 'required|string|max:255',
            'plan_fecha_inicial' => 'required|date',
            'plan_fecha_final' => 'required|date|after_or_equal:plan_fecha_inicial',
            'plan_descripcion' => 'nullable|string|max:1000',
        ]);

        Planificacion::create($request->all());

        return redirect()->back()->with('success', '✅ Planificación creada correctamente.');
    }

    public function update(Request $request, $id)
    {
        $plan = Planificacion::findOrFail($id);

        $request->validate([
            'plan_nombre' => 'required|string|max:255',
            'plan_fecha_inicial' => 'required|date',
            'plan_fecha_final' => 'required|date|after_or_equal:plan_fecha_inicial',
            'plan_descripcion' => 'nullable|string|max:1000',
        ]);

        $plan->update($request->all());

        return redirect()->back()->with('success', '✏️ Planificación actualizada correctamente.');
    }

    public function destroy($id)
    {
        $plan = Planificacion::findOrFail($id);
        $plan->delete();

        return redirect()->back()->with('success', '🗑️ Planificación eliminada correctamente.');
    }
}
