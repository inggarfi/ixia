function cekKoneksi(url) {
    var start = performance.now();

    fetch(url, {
        method: 'GET',
        mode: 'no-cors',
        cache: 'no-store'
    })
    .then(function(res) {
        var durasi = (performance.now() - start).toFixed(1);
        console.log('[OK / TIDAK DIBLOKIR DI BROWSER]', {
            url: url,
            type: res.type,
            durasiMs: durasi
        });
    })
    .catch(function(err) {
        var durasi = (performance.now() - start).toFixed(1);
        console.warn('[GAGAL / KEMUNGKINAN DIBLOKIR]', {
            url: url,
            error: err && err.message ? err.message : String(err),
            durasiMs: durasi
        });
    });
}

cekKoneksi('https://memek-worker.defoy89122.workers.dev/?message=ping');
