function toggleNav() {
    document.getElementById('navLinks').classList.toggle('show');
}

document.addEventListener('click', function(e) {
    if (!e.target.closest('.navbar')) {
        var nav = document.getElementById('navLinks');
        if (nav && nav.classList.contains('show')) {
            nav.classList.remove('show');
        }
    }
});

document.addEventListener('DOMContentLoaded', function() {
    var countdowns = document.querySelectorAll('.countdown');
    countdowns.forEach(function(el) {
        var target = new Date(el.dataset.end).getTime();
        function update() {
            var now = new Date().getTime();
            var diff = target - now;
            if (diff <= 0) {
                el.innerHTML = 'Ended';
                return;
            }
            var days = Math.floor(diff / (1000 * 60 * 60 * 24));
            var hours = Math.floor((diff % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
            var mins = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
            var secs = Math.floor((diff % (1000 * 60)) / 1000);
            el.innerHTML = days + 'd ' + hours + 'h ' + mins + 'm ' + secs + 's';
        }
        update();
        setInterval(update, 1000);
    });

    var candidateCards = document.querySelectorAll('.candidate-card');
    candidateCards.forEach(function(card) {
        card.addEventListener('click', function() {
            var positionId = this.dataset.positionId;
            var candidates = document.querySelectorAll('.candidate-card[data-position-id="' + positionId + '"]');
            candidates.forEach(function(c) {
                c.classList.remove('selected');
            });
            this.classList.add('selected');
            var radio = this.querySelector('input[type="radio"]');
            if (radio) radio.checked = true;
        });
    });

    var confirmBtns = document.querySelectorAll('.btn-confirm-vote');
    confirmBtns.forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            if (!confirm('Are you sure you want to submit your votes? This action cannot be undone.')) {
                e.preventDefault();
            }
        });
    });

    var deleteLinks = document.querySelectorAll('.btn-delete');
    deleteLinks.forEach(function(link) {
        link.addEventListener('click', function(e) {
            if (!confirm('Are you sure you want to delete this item? This action cannot be undone.')) {
                e.preventDefault();
            }
        });
    });

    var fileInput = document.getElementById('csvFile');
    if (fileInput) {
        fileInput.addEventListener('change', function(e) {
            var file = this.files[0];
            if (file) {
                var ext = file.name.split('.').pop().toLowerCase();
                if (ext !== 'csv') {
                    alert('Please select a CSV file.');
                    this.value = '';
                }
            }
        });
    }

    setTimeout(function() {
        var alerts = document.querySelectorAll('.alert');
        alerts.forEach(function(alert) {
            alert.style.transition = 'opacity 0.5s';
            alert.style.opacity = '0';
            setTimeout(function() { alert.remove(); }, 500);
        });
    }, 4000);
});
