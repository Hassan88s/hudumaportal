<?php

namespace App\Http\Controllers;

use App\Helpers\FlashMsg;
use App\RidePackage;
use App\RideVehicleType;
use App\RiderSubscription;
use Illuminate\Http\Request;

/**
 * Pricing for ride booking.
 *
 * Riders pay for a package rather than giving up a cut of each fare, so this
 * screen is where the money is set. One page shows every category with its
 * packages, and saves them all at once: the nine figures are compared
 * against each other far more often than any one is edited alone, so making
 * each a separate form would be the wrong shape.
 */
class RidePackageController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:ride-package-manage');
    }

    public function index()
    {
        return view('backend.pages.ride.packages', [
            'categories' => RideVehicleType::with('packages')->orderBy('sort_order')->orderBy('id')->get(),
            'currency'   => app(\App\Services\RideService::class)->currency(),
            'sold'       => $this->soldCounts(),
        ]);
    }

    /**
     * How many riders are on each package right now.
     *
     * Shown beside the price because changing a package people are already
     * on is a different decision from changing one nobody has bought.
     */
    protected function soldCounts(): array
    {
        return RiderSubscription::where('status', RiderSubscription::ACTIVE)
            ->selectRaw('package_id, COUNT(*) AS total')
            ->groupBy('package_id')
            ->pluck('total', 'package_id')
            ->all();
    }

    /**
     * Save every package on the screen.
     *
     * Only packages that were on the page are touched. A row added by
     * somebody else while this form was open is left alone rather than
     * deleted for being absent.
     */
    public function update(Request $request)
    {
        $request->validate([
            'packages'                  => 'required|array',
            'packages.*.name'           => 'required|string|max:100',
            'packages.*.price'          => 'required|numeric|min:0',
            'packages.*.ride_limit'     => 'required|integer|min:0',
            'packages.*.duration_days'  => 'required|integer|min:1|max:3650',
            'packages.*.description'    => 'nullable|string|max:255',
        ], [
            'packages.*.ride_limit.min' => __('A trip limit cannot be negative. Use 0 for no limit.'),
        ]);

        $saved = 0;

        foreach ($request->input('packages') as $id => $fields) {
            $package = RidePackage::find($id);
            if (! $package) {
                continue;
            }

            $package->update([
                'name'          => $fields['name'],
                'price'         => $fields['price'],
                'ride_limit'    => (int) $fields['ride_limit'],
                'duration_days' => (int) $fields['duration_days'],
                'description'   => $fields['description'] ?? null,
                // An unticked checkbox sends nothing, which has to read as off
                // rather than as "leave it as it was".
                'status'        => isset($fields['status']) ? 1 : 0,
            ]);

            $saved++;
        }

        return redirect()->route('admin.ride.packages')
            ->with(FlashMsg::item_new(__(':count package(s) saved.', ['count' => $saved])));
    }

    public function store(Request $request)
    {
        $request->validate([
            'vehicle_type_id' => 'required|integer|exists:ride_vehicle_types,id',
            'name'            => 'required|string|max:100',
            'price'           => 'required|numeric|min:0',
            'ride_limit'      => 'required|integer|min:0',
            'duration_days'   => 'required|integer|min:1|max:3650',
        ]);

        $next = RidePackage::where('vehicle_type_id', $request->vehicle_type_id)->max('sort_order');

        RidePackage::create([
            'vehicle_type_id' => $request->vehicle_type_id,
            'name'            => $request->name,
            'price'           => $request->price,
            'ride_limit'      => (int) $request->ride_limit,
            'duration_days'   => (int) $request->duration_days,
            'status'          => 1,
            'sort_order'      => (int) $next + 1,
        ]);

        return redirect()->route('admin.ride.packages')
            ->with(FlashMsg::item_new(__('Package added.')));
    }

    /**
     * Remove a package.
     *
     * Refused while riders are on it: their subscription keeps its own copy
     * of the terms and would survive, but the history would lose the thing
     * they bought. Switching it off takes it out of the shop without that.
     */
    public function destroy($id)
    {
        $package = RidePackage::findOrFail($id);

        $onIt = RiderSubscription::where('package_id', $package->id)
            ->where('status', RiderSubscription::ACTIVE)
            ->count();

        if ($onIt > 0) {
            return redirect()->route('admin.ride.packages')->with(FlashMsg::item_delete(
                __('That package cannot be deleted: :count rider(s) are on it. Switch it off instead.', ['count' => $onIt])
            ));
        }

        $package->delete();

        return redirect()->route('admin.ride.packages')
            ->with(FlashMsg::item_new(__('Package deleted.')));
    }
}
