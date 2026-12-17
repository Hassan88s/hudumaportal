<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

/**
 * One line in the admin audit trail.
 *
 * The admin's name, email and roles are stored on the row rather than read
 * through a relation: the log has to keep saying what was true at the time,
 * even after the admin is renamed or removed. admin() is only for linking to
 * an account that still exists.
 */
class AdminActivityLog extends Model
{
    protected $table = 'admin_activity_logs';

    /** Rows are written once and never touched again. */
    public $timestamps = false;

    protected $fillable = [
        'admin_id', 'admin_name', 'admin_email', 'admin_roles',
        'event', 'description',
        'route_name', 'method', 'url',
        'ip', 'user_agent', 'properties', 'created_at',
    ];

    protected $casts = [
        'properties' => 'array',
        'created_at' => 'datetime',
    ];

    public function admin()
    {
        return $this->belongsTo(Admin::class, 'admin_id');
    }

    /** Bootstrap colour for the event badge. */
    public function badgeClass(): string
    {
        return [
            'login'        => 'success',
            'logout'       => 'secondary',
            'login_failed' => 'danger',
            'otp_failed'   => 'danger',
            'create'       => 'primary',
            'update'       => 'info',
            'delete'       => 'danger',
        ][$this->event] ?? 'dark';
    }

    /** The event name as a Super Admin should read it. */
    public function eventLabel(): string
    {
        return [
            'login'        => __('Logged in'),
            'logout'       => __('Logged out'),
            'login_failed' => __('Failed login'),
            'otp_failed'   => __('Failed OTP'),
            'create'       => __('Created'),
            'update'       => __('Updated'),
            'delete'       => __('Deleted'),
            'action'       => __('Action'),
        ][$this->event] ?? $this->event;
    }
}
