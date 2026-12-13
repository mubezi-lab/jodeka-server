@extends('layouts.admin')

@section('title', 'Permanent Hotspot Users')

@section('content')
@php
    $formatBytes = function ($bytes) {
        $bytes = (int) $bytes;
        if ($bytes >= 1073741824) return number_format($bytes / 1073741824, 2) . ' GB';
        if ($bytes >= 1048576) return number_format($bytes / 1048576, 2) . ' MB';
        if ($bytes >= 1024) return number_format($bytes / 1024, 2) . ' KB';
        return number_format($bytes) . ' B';
    };
@endphp

<style>
    .permanent-page{font-family:Inter,ui-sans-serif,system-ui,sans-serif;color:#0f2747}
    .permanent-head,.permanent-actions,.panel-head{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
    .permanent-head h1{margin:0;font-size:30px}.permanent-head p{margin:5px 0 0;color:#64748b}
    .permanent-actions{justify-content:flex-end}.btn{display:inline-flex;align-items:center;gap:7px;border:0;border-radius:9px;padding:11px 15px;font-weight:800;text-decoration:none;cursor:pointer}
    .btn-primary{background:#2563eb;color:#fff}.btn-green{background:#059669;color:#fff}.btn-dark{background:#17375f;color:#fff}.btn-danger{background:#dc2626;color:#fff}.btn-light{background:#eaf1fb;color:#17375f}
    .notice{margin:18px 0;padding:12px 15px;border-radius:9px}.notice.success{background:#dcfce7;color:#166534}.notice.error{background:#fee2e2;color:#991b1b}
    .panel{margin-top:18px;background:#fff;border:1px solid #e2e8f0;border-radius:14px;box-shadow:0 8px 24px rgba(15,39,71,.06);overflow:hidden}
    .panel-head{padding:18px 20px;border-bottom:1px solid #e2e8f0}.panel-head h2{margin:0;font-size:19px}
    .form-grid{display:grid;grid-template-columns:repeat(6,minmax(130px,1fr));gap:12px;padding:18px 20px}
    label{display:block;font-size:12px;font-weight:800;margin-bottom:6px}.field{width:100%;box-sizing:border-box;border:1px solid #cbd5e1;border-radius:8px;padding:10px;background:#fff}
    .form-action{display:flex;align-items:end}.table-wrap{overflow-x:auto}table{width:100%;border-collapse:collapse;min-width:1100px}th,td{padding:12px 14px;border-bottom:1px solid #e2e8f0;text-align:left;font-size:13px}th{background:#f8fafc;font-size:11px;text-transform:uppercase;color:#475569}
    .pill{display:inline-flex;padding:5px 9px;border-radius:999px;font-size:11px;font-weight:800}.online{background:#dcfce7;color:#047857}.offline{background:#e2e8f0;color:#475569}.staff{background:#dbeafe;color:#1d4ed8}.customer{background:#fef3c7;color:#a16207}.disabled{background:#fee2e2;color:#b91c1c}
    .money{font-weight:800;color:#b45309}.muted{color:#64748b}.pay-form{display:flex;gap:6px}.pay-form input{width:110px}
    .clickable-row{cursor:pointer;transition:background .15s ease}.clickable-row:hover,.clickable-row:focus{background:#f0f7ff;outline:none}.open-hint{color:#2563eb;font-weight:800;white-space:nowrap}
    .user-dialog{width:min(930px,calc(100% - 30px));max-height:90vh;padding:0;border:0;border-radius:14px;color:#0f2747;box-shadow:0 24px 70px rgba(15,39,71,.3)}.user-dialog::backdrop{background:rgba(15,23,42,.62)}
    .user-dialog-body{padding:18px 20px;overflow:auto}.user-details-grid{display:grid;grid-template-columns:repeat(3,minmax(160px,1fr));gap:12px;margin-bottom:18px}.detail-card{padding:12px;border:1px solid #e2e8f0;border-radius:10px;background:#f8fafc}.detail-card span{display:block;margin-bottom:4px;font-size:11px;font-weight:800;text-transform:uppercase;color:#64748b}.detail-card strong{font-size:14px;word-break:break-word}
    .user-actions{display:flex;align-items:center;gap:9px;flex-wrap:wrap;padding-top:16px;border-top:1px solid #e2e8f0}.device-form{display:flex;align-items:end;gap:7px;flex-wrap:wrap}.device-form>div{min-width:220px}.device-form .field{min-width:220px}.device-form-actions{display:flex;gap:7px}
    .payment-dialog{width:min(820px,calc(100% - 30px));max-height:85vh;padding:0;border:0;border-radius:14px;color:#0f2747;box-shadow:0 24px 70px rgba(15,39,71,.3)}.payment-dialog::backdrop{background:rgba(15,23,42,.62)}
    .payment-dialog-head{display:flex;align-items:flex-start;justify-content:space-between;gap:15px;padding:18px 20px;border-bottom:1px solid #e2e8f0}.payment-dialog-head h3{margin:0;font-size:20px}.payment-dialog-head p{margin:4px 0 0}.dialog-close{border:0;background:#e2e8f0;color:#334155;border-radius:999px;width:34px;height:34px;font-size:20px;cursor:pointer}.payment-dialog-body{padding:18px 20px;overflow:auto}.payment-summary{display:flex;gap:12px;flex-wrap:wrap;margin-bottom:15px}.payment-summary span{padding:9px 12px;border-radius:8px;background:#eff6ff;font-weight:800}.payment-history-table{min-width:680px}.empty-history{text-align:center;padding:32px 15px;color:#64748b;background:#f8fafc;border-radius:10px}
    @media(max-width:1100px){.form-grid{grid-template-columns:repeat(2,minmax(150px,1fr))}}@media(max-width:650px){.form-grid,.user-details-grid{grid-template-columns:1fr}.user-actions,.pay-form,.device-form{align-items:stretch;flex-direction:column}.pay-form input,.device-form>div,.device-form .field{width:100%;min-width:0}}
</style>

<div class="permanent-page">
    <div class="permanent-head">
        <div>
            <h1>Permanent Hotspot Users</h1>
            <p>Monitor staff and daily-paying customers who connect automatically.</p>
        </div>
        <div class="permanent-actions">
            <a class="btn btn-light" href="{{ route('hotspot-vouchers.index') }}">Vouchers</a>
            <form method="POST" action="{{ route('hotspot-permanent-users.sync') }}">
                @csrf
                <button class="btn btn-green" type="submit">Sync Now</button>
            </form>
        </div>
    </div>

    @if(session('success'))<div class="notice success">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="notice error">{{ session('error') }}</div>@endif
    @if($errors->any())<div class="notice error">{{ $errors->first() }}</div>@endif

    <section class="panel">
        <div class="panel-head"><h2>Add Permanent User</h2><span class="muted">MikroTik IP Binding must remain bypassed.</span></div>
        <form method="POST" action="{{ route('hotspot-permanent-users.store') }}" class="form-grid">
            @csrf
            <div><label>Router</label><select class="field" name="network_router_id" required>@foreach($routers as $router)<option value="{{ $router->id }}">{{ $router->name }}</option>@endforeach</select></div>
            <div><label>Name</label><input class="field" name="name" value="{{ old('name') }}" required></div>
            <div><label>Phone</label><input class="field" name="phone" value="{{ old('phone') }}" placeholder="07XXXXXXXX"></div>
            <div><label>MAC Address</label><input class="field" name="mac_address" value="{{ old('mac_address') }}" placeholder="AA:BB:CC:DD:EE:FF" required></div>
            <div><label>User Type</label><select class="field" name="user_type" required><option value="daily_customer">Daily Customer</option><option value="staff">Staff</option></select></div>
            <div><label>Daily Rate</label><input class="field" type="number" min="0" name="daily_rate" value="{{ old('daily_rate', 500) }}"></div>
            <div class="form-action"><button class="btn btn-primary" type="submit">Add User</button></div>
        </form>
    </section>

    <section class="panel">
        <div class="panel-head"><h2>Users ({{ $users->count() }})</h2><span class="muted">Usage date: {{ $today }}</span></div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>User</th><th>Type</th><th>Status</th><th>Phone / MAC</th><th>IP</th><th>Today's Usage</th><th>Estimated Value</th><th>Last Seen</th><th>Outstanding</th><th>Details</th></tr></thead>
                <tbody>
                @forelse($users as $user)
                    @php
                        $usage = $user->usages->first();
                        $totalBytes = (int)($usage?->bytes_in ?? 0) + (int)($usage?->bytes_out ?? 0);
                        $balance = (float)($user->outstanding_balance ?? 0) - (float)($user->outstanding_paid ?? 0);
                    @endphp
                    <tr class="clickable-row" tabindex="0" role="button" aria-label="Open details for {{ $user->name }}" onclick="document.getElementById('user-details-{{ $user->id }}').showModal()" onkeydown="if(event.key === 'Enter' || event.key === ' '){event.preventDefault();document.getElementById('user-details-{{ $user->id }}').showModal()}">
                        <td><strong>{{ $user->name }}</strong><br><span class="muted">{{ $user->router?->name }}</span></td>
                        <td><span class="pill {{ $user->user_type === 'staff' ? 'staff' : 'customer' }}">{{ $user->user_type === 'staff' ? 'Staff' : 'Daily Customer' }}</span></td>
                        <td><span class="pill {{ !$user->enabled ? 'disabled' : ($user->is_online ? 'online' : 'offline') }}">{{ !$user->enabled ? 'Deactivated' : ($user->is_online ? 'Online' : 'Offline') }}</span></td>
                        <td>{{ $user->phone ?: '-' }}<br><span class="muted">{{ $user->mac_address }}</span></td>
                        <td>{{ $user->last_ip ?: '-' }}</td>
                        <td><strong>{{ $formatBytes($totalBytes) }}</strong><br><span class="muted">Up {{ $formatBytes($usage?->bytes_in ?? 0) }} / Down {{ $formatBytes($usage?->bytes_out ?? 0) }}</span></td>
                        <td class="money">TZS {{ number_format((int) ($usage?->data_value ?? 0)) }}</td>
                        <td>{{ $user->last_seen_at?->timezone('Africa/Dar_es_Salaam')->format('d/m/Y H:i') ?? '-' }}</td>
                        <td class="money">TZS {{ number_format(max(0, $balance), 0) }}</td>
                        <td><span class="open-hint">Open →</span>
                            <dialog class="user-dialog" id="user-details-{{ $user->id }}" onclick="event.stopPropagation()">
                                <div class="payment-dialog-head">
                                    <div><h3>{{ $user->name }}</h3><p class="muted">Permanent Hotspot User Details</p></div>
                                    <button class="dialog-close" type="button" aria-label="Close" onclick="this.closest('dialog').close()">&times;</button>
                                </div>
                                <div class="user-dialog-body">
                                    <div class="user-details-grid">
                                        <div class="detail-card"><span>Type</span><strong>{{ $user->user_type === 'staff' ? 'Staff' : 'Daily Customer' }}</strong></div>
                                        <div class="detail-card"><span>Status</span><strong>{{ !$user->enabled ? 'Deactivated' : ($user->is_online ? 'Online' : 'Offline') }}</strong></div>
                                        <div class="detail-card"><span>Phone</span><strong>{{ $user->phone ?: '-' }}</strong></div>
                                        <div class="detail-card"><span>MAC Address</span><strong>{{ $user->mac_address }}</strong></div>
                                        <div class="detail-card"><span>IP Address</span><strong>{{ $user->last_ip ?: '-' }}</strong></div>
                                        <div class="detail-card"><span>Router</span><strong>{{ $user->router?->name ?: '-' }}</strong></div>
                                        <div class="detail-card"><span>Today's Usage</span><strong>{{ $formatBytes($totalBytes) }}</strong></div>
                                        <div class="detail-card"><span>Estimated Value</span><strong>TZS {{ number_format((int) ($usage?->data_value ?? 0)) }}</strong></div>
                                        <div class="detail-card"><span>Outstanding Debt</span><strong>TZS {{ number_format(max(0, $balance), 0) }}</strong></div>
                                    </div>

                                    <div class="user-actions">
                                        @if($user->user_type === 'daily_customer')
                                            <form class="pay-form" method="POST" action="{{ route('hotspot-permanent-users.payments.store', $user) }}">
                                                @csrf
                                                <input class="field" type="number" name="amount" min="1" value="500" required>
                                                <button class="btn btn-green" type="submit">Pay</button>
                                            </form>
                                        @endif

                                        @if($user->user_type === 'daily_customer' && $user->enabled && $user->normalized_phone && $balance > 0)
                                            <form method="POST" action="{{ route('hotspot-permanent-users.debt-reminder.store', $user) }}" onsubmit="return confirm('Tuma SMS ya deni la TZS {{ number_format(max(0, $balance), 0) }} kwa {{ $user->name }}?')">
                                                @csrf
                                                <button class="btn btn-primary" type="submit">Send Debt SMS</button>
                                            </form>
                                        @endif

                                        <button class="btn btn-light" type="button" onclick="document.getElementById('payment-history-{{ $user->id }}').showModal()">Payment History</button>

                                        <form class="device-form" method="POST" action="{{ route('hotspot-permanent-users.device.update', $user) }}" onsubmit="return confirm('Badilisha device hii? MAC ya zamani itaondolewa MikroTik na MAC mpya itawezeshwa.')">
                                            @csrf
                                            @method('PATCH')
                                            <div><label for="mac_address_{{ $user->id }}">New MAC Address</label><input id="mac_address_{{ $user->id }}" class="field" name="mac_address" placeholder="AA:BB:CC:DD:EE:FF" pattern="([0-9A-Fa-f]{2}:){5}[0-9A-Fa-f]{2}" required></div>
                                            <div class="device-form-actions"><button class="btn btn-dark" type="submit">Change Device</button></div>
                                        </form>

                                        <form method="POST" action="{{ route('hotspot-permanent-users.toggle', $user) }}" onsubmit="return confirm('{{ $user->enabled ? 'Deactivate this user and remove MikroTik internet bypass? Their history will remain.' : 'Reactivate this user and restore MikroTik internet bypass?' }}')">
                                            @csrf
                                            @method('PATCH')
                                            <button class="btn {{ $user->enabled ? 'btn-danger' : 'btn-green' }}" type="submit">{{ $user->enabled ? 'Deactivate' : 'Reactivate' }}</button>
                                        </form>
                                    </div>
                                </div>
                            </dialog>

                            <dialog class="payment-dialog" id="payment-history-{{ $user->id }}" onclick="event.stopPropagation()">
                                <div class="payment-dialog-head">
                                    <div><h3>Payment History — {{ $user->name }}</h3><p class="muted">{{ $user->phone ?: 'No phone number' }} · {{ $user->user_type === 'staff' ? 'Staff' : 'Daily Customer' }}</p></div>
                                    <button class="dialog-close" type="button" aria-label="Close" onclick="this.closest('dialog').close()">&times;</button>
                                </div>
                                <div class="payment-dialog-body">
                                    @if($user->payments->isNotEmpty())
                                        <div class="payment-summary"><span>{{ $user->payments->count() }} payment(s)</span><span>Total: TZS {{ number_format((float) $user->payments->sum('amount'), 0) }}</span></div>
                                        <div class="table-wrap"><table class="payment-history-table"><thead><tr><th>Date</th><th>Amount</th><th>Method</th><th>Reference</th><th>Allocated</th><th>Credit</th></tr></thead><tbody>
                                        @foreach($user->payments as $payment)
                                            <tr><td>{{ $payment->paid_at?->timezone('Africa/Dar_es_Salaam')->format('d/m/Y H:i') ?? '-' }}</td><td><strong>TZS {{ number_format((float) $payment->amount, 0) }}</strong></td><td>{{ strtoupper($payment->method) }}</td><td>{{ $payment->reference ?: '-' }}</td><td>TZS {{ number_format((float) $payment->allocated_amount, 0) }}</td><td>TZS {{ number_format((float) $payment->credit_amount, 0) }}</td></tr>
                                        @endforeach
                                        </tbody></table></div>
                                    @else
                                        <div class="empty-history">No payment history for this user.</div>
                                    @endif
                                </div>
                            </dialog>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="10" style="text-align:center;padding:35px">No permanent users registered.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
