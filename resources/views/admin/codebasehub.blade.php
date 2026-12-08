<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title>CodeBaseHub Integration Status | Vocabot Admin</title>
  <style>
    body {
      margin: 0;
      font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
      background: #0b0618;
      color: #f8fafc;
      line-height: 1.5;
      padding: 32px 20px;
    }
    .wrap {
      max-width: 960px;
      margin: 0 auto;
    }
    .header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 16px;
      margin-bottom: 24px;
    }
    .card {
      background: rgba(24, 15, 48, 0.9);
      border: 1px solid rgba(168, 85, 247, 0.25);
      border-radius: 14px;
      padding: 20px 24px;
      margin-bottom: 20px;
    }
    .grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
      gap: 14px;
    }
    .label {
      font-size: 0.78rem;
      text-transform: uppercase;
      letter-spacing: 0.06em;
      color: #a7a0ba;
    }
    .val {
      font-size: 1.1rem;
      font-weight: 700;
      margin-top: 4px;
    }
    .badge {
      display: inline-block;
      padding: 4px 10px;
      border-radius: 999px;
      font-size: 0.8rem;
      font-weight: 600;
      background: rgba(124, 58, 237, 0.25);
      border: 1px solid rgba(168, 85, 247, 0.45);
    }
    .btn {
      background: linear-gradient(135deg, #6d28d9, #a855f7);
      color: #fff;
      border: none;
      border-radius: 999px;
      padding: 10px 20px;
      font-weight: 600;
      cursor: pointer;
    }
    table {
      width: 100%;
      border-collapse: collapse;
      font-size: 0.9rem;
    }
    th, td {
      text-align: left;
      padding: 10px 8px;
      border-bottom: 1px solid rgba(255, 255, 255, 0.08);
    }
    .alert {
      padding: 12px 16px;
      border-radius: 10px;
      margin-bottom: 18px;
      background: rgba(124, 58, 237, 0.2);
      border: 1px solid rgba(168, 85, 247, 0.4);
    }
    .error-box {
      padding: 12px 16px;
      border-radius: 10px;
      background: rgba(239, 68, 68, 0.14);
      border: 1px solid rgba(239, 68, 68, 0.4);
      color: #fecaca;
    }
  </style>
</head>
<body>
  <div class="wrap">
    <div class="header">
      <div>
        <h1 style="margin: 0;">CodeBaseHub Integration</h1>
        <p style="margin: 4px 0 0; color: #a7a0ba;">Central content, theme, and synchronization status for Vocabot</p>
      </div>
      <form method="POST" action="{{ route('admin.codebasehub.sync') }}">
        @csrf
        <input type="hidden" name="scope" value="full">
        <button type="submit" class="btn">Sync Now</button>
      </form>
    </div>

    @if(session('status_message'))
      <div class="alert">{{ session('status_message') }}</div>
    @endif

    <div class="card grid">
      <div>
        <div class="label">Integration Enabled</div>
        <div class="val">{{ $status['enabled'] ? 'Enabled' : 'Disabled' }}</div>
      </div>
      <div>
        <div class="label">Connection Status</div>
        <div class="val"><span class="badge">{{ $status['connection_status'] }}</span></div>
      </div>
      <div>
        <div class="label">Connected Website ID</div>
        <div class="val">{{ $status['website_id'] ?: 'Not configured' }}</div>
      </div>
      <div>
        <div class="label">Current Sync Status</div>
        <div class="val">{{ $status['current_status'] }}</div>
      </div>
      <div>
        <div class="label">Last Successful Sync</div>
        <div class="val">{{ $status['last_successful_sync'] ? $status['last_successful_sync']->toDateTimeString() : 'Never' }}</div>
      </div>
      <div>
        <div class="label">Last Attempted Sync</div>
        <div class="val">{{ $status['last_attempted_sync'] ? $status['last_attempted_sync']->toDateTimeString() : 'Never' }}</div>
      </div>
    </div>

    <div class="card grid">
      <div>
        <div class="label">Published Synced Pages</div>
        <div class="val">{{ $status['counts']['published_pages'] }} / {{ $status['counts']['pages'] }}</div>
      </div>
      <div>
        <div class="label">Media Assets</div>
        <div class="val">{{ $status['counts']['media'] }}</div>
      </div>
      <div>
        <div class="label">Public Settings</div>
        <div class="val">{{ $status['counts']['settings'] }}</div>
      </div>
      <div>
        <div class="label">Central Base URL</div>
        <div class="val" style="font-size: 0.95rem; word-break: break-all;">{{ $status['base_url'] ?: 'Not configured' }}</div>
      </div>
    </div>

    @if(!empty($status['last_error']))
      <div class="card">
        <div class="label" style="margin-bottom: 8px;">Last Error</div>
        <div class="error-box">{{ $status['last_error'] }}</div>
      </div>
    @endif

    <div class="card">
      <div class="label" style="margin-bottom: 12px;">Recent Synchronization Logs</div>
      @if($status['recent_logs']->isEmpty())
        <p style="color: #a7a0ba; margin: 0;">No synchronization runs recorded yet.</p>
      @else
        <table>
          <thead>
            <tr>
              <th>Direction</th>
              <th>Scope</th>
              <th>Status</th>
              <th>Started</th>
              <th>Completed</th>
            </tr>
          </thead>
          <tbody>
            @foreach($status['recent_logs'] as $log)
              <tr>
                <td>{{ $log->direction }}</td>
                <td>{{ $log->scope }}</td>
                <td><span class="badge">{{ $log->status }}</span></td>
                <td>{{ $log->started_at?->toDateTimeString() ?? '-' }}</td>
                <td>{{ $log->completed_at?->toDateTimeString() ?? '-' }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      @endif
    </div>
  </div>
</body>
</html>
