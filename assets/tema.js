/* Pengalih mode gelap / terang. Pilihan disimpan di localStorage. */
(function () {
    var KUNCI = 'buku-tamu-tema';
    var akar = document.documentElement;
    var media = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;

    function temaSistem() {
        return media && media.matches ? 'gelap' : 'terang';
    }

    function tersimpan() {
        try {
            var nilai = localStorage.getItem(KUNCI);
            return nilai === 'gelap' || nilai === 'terang' ? nilai : null;
        } catch (e) {
            return null;
        }
    }

    function simpan(tema) {
        try {
            localStorage.setItem(KUNCI, tema);
        } catch (e) {}
    }

    function terapkan(tema) {
        var gelap = tema === 'gelap';
        akar.setAttribute('data-tema', tema);

        var tombol = document.querySelectorAll('[data-tema-toggle]');
        for (var i = 0; i < tombol.length; i++) {
            tombol[i].setAttribute('aria-pressed', gelap ? 'true' : 'false');
            tombol[i].setAttribute('aria-label', gelap ? 'Aktifkan mode terang' : 'Aktifkan mode gelap');
            tombol[i].setAttribute('title', gelap ? 'Mode terang' : 'Mode gelap');
        }
    }

    function temaAktif() {
        return akar.getAttribute('data-tema') === 'gelap' ? 'gelap' : 'terang';
    }

    terapkan(temaAktif());

    document.addEventListener('click', function (e) {
        var tombol = e.target.closest ? e.target.closest('[data-tema-toggle]') : null;
        if (!tombol) {
            return;
        }
        var berikut = temaAktif() === 'gelap' ? 'terang' : 'gelap';
        simpan(berikut);
        terapkan(berikut);
    });

    if (media && media.addEventListener) {
        media.addEventListener('change', function () {
            if (!tersimpan()) {
                terapkan(temaSistem());
            }
        });
    }
})();
