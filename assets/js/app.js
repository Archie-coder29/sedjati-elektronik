var toast = document.getElementById('toastWrap');
if (toast) {
    setTimeout(function () { toast.style.display = 'none'; }, 5500);
}

document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
        if (form.dataset.confirm && !confirm(form.dataset.confirm)) {
            event.preventDefault();
        }
    });
});

var clockTime = document.getElementById('jamHM');
var clockSeconds = document.getElementById('jamS');
if (clockTime && clockSeconds) {
    var jakartaClock = new Intl.DateTimeFormat('id-ID', {
        timeZone: 'Asia/Jakarta', hour: '2-digit', minute: '2-digit', second: '2-digit',
        hourCycle: 'h23'
    });

    function updateClock() {
        var time = {};
        jakartaClock.formatToParts(new Date()).forEach(function (part) {
            time[part.type] = part.value;
        });
        clockTime.textContent = time.hour + ':' + time.minute;
        clockSeconds.textContent = ':' + time.second + ' WIB';
    }

    updateClock();
    setInterval(updateClock, 1000);
}
