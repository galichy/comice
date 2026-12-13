<script>
// Botón «Generar»: contraseña aleatoria de 12 caracteres con letras y números (sin caracteres ambiguos)
document.querySelectorAll('[data-generar]').forEach(function (btn) {
    btn.addEventListener('click', function () {
        var campo = document.getElementById(btn.getAttribute('data-generar'));
        var letras = 'abcdefghijkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ', nums = '23456789', todo = letras + nums;
        function azar(set) { var a = new Uint32Array(1); crypto.getRandomValues(a); return set.charAt(a[0] % set.length); }
        var p = [azar(letras), azar(nums)];
        while (p.length < 12) p.push(azar(todo));
        for (var i = p.length - 1; i > 0; i--) { var a = new Uint32Array(1); crypto.getRandomValues(a); var j = a[0] % (i + 1); var t = p[i]; p[i] = p[j]; p[j] = t; }
        campo.value = p.join('');
        campo.select();
    });
});
</script>
