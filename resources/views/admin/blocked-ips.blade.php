<!doctype html>
<html lang="it">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Indirizzi IP bloccati | Local Up</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Jost:wght@400;500;600;700;800&family=Syne:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body>
    <header class="admin-header">
        <div class="header-inner">
            <div class="admin-brand">LOCAL UP <span>ADMIN</span></div>
            <form action="{{ route('admin.logout') }}" method="post">
                @csrf
                <button class="logout" type="submit">Esci</button>
            </form>
        </div>
    </header>

    <main class="admin-main detail-main">
        <a class="back-link" href="{{ route('admin.leads.index') }}">← Torna ai contatti</a>
        <p class="eyebrow">Protezione moduli</p>
        <h1>Indirizzi IP bloccati</h1>
        <p class="intro">Gli invii da questi indirizzi vengono scartati su tutte le landing, senza creare contatti o inviare notifiche.</p>

        @if(session('status'))<p class="admin-notice" role="status">{{ session('status') }}</p>@endif
        @error('ip_address')<p class="alert" role="alert">{{ $message }}</p>@enderror

        <section class="ip-block-card" aria-labelledby="add-ip-title">
            <h2 id="add-ip-title">Blocca un indirizzo IP</h2>
            <form class="ip-block-form" action="{{ route('admin.blocked-ips.store') }}" method="post">
                @csrf
                <label for="ip_address">Indirizzo IPv4 o IPv6</label>
                <div><input id="ip_address" name="ip_address" type="text" inputmode="text" required maxlength="45" value="{{ old('ip_address') }}" placeholder="Es. 203.0.113.10"><button class="ip-action" type="submit">Blocca IP</button></div>
            </form>
            <p>Puoi anche bloccare con un clic l'IP di un nuovo contatto dalla sua scheda. I contatti ricevuti prima di questa funzione non hanno l'IP registrato. Se contatti diversi mostrano tutti lo stesso IP, verifica la configurazione del proxy prima di bloccarlo.</p>
        </section>

        <section class="ip-block-list" aria-labelledby="blocked-ip-title">
            <h2 id="blocked-ip-title">Bloccati ({{ $blockedIps->count() }})</h2>
            @forelse($blockedIps as $blockedIp)
                <div class="ip-block-row">
                    <div><strong>{{ $blockedIp->ip_address }}</strong><span>Dal {{ \Illuminate\Support\Carbon::parse($blockedIp->created_at)->format('d/m/Y H:i') }}</span></div>
                    <form action="{{ route('admin.blocked-ips.destroy', $blockedIp->id) }}" method="post">
                        @csrf
                        @method('DELETE')
                        <button class="ip-action ip-action-unblock" type="submit">Sblocca</button>
                    </form>
                </div>
            @empty
                <p class="ip-block-empty">Nessun indirizzo IP bloccato.</p>
            @endforelse
        </section>
    </main>
</body>
</html>
