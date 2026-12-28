// Toucher une image l'agrandit ; Fermer, Échap ou un clic à côté referme.
(function () {
	var images = [].slice.call(document.querySelectorAll('.agrandir img')).filter(function (i) { return !i.closest('a'); });
	if (!images.length || !window.HTMLDialogElement) { return; }
	var racine = document.querySelector('.calme'), n = 0;
	var d = document.createElement('dialog');
	d.className = 'loupe';
	d.setAttribute('aria-label', 'Image agrandie');
	d.innerHTML = '<div class="loupe-barre"><button type="button" class="btn clair" data-pas="-1">Précédente</button><button type="button" class="btn clair" data-pas="1">Suivante</button><button type="button" class="btn" data-fermer autofocus>Fermer</button></div><img alt="">';
	racine.appendChild(d);
	var vue = d.querySelector('img');
	function montre(i) {
		n = (i + images.length) % images.length;
		var petite = images[n].currentSrc || images[n].src;
		vue.onerror = function () { vue.onerror = null; vue.src = petite; };
		vue.src = images[n].src.replace(/-\d+x\d+(?=\.\w+$)/, '');
		vue.alt = images[n].alt;
	}
	images.forEach(function (img, i) {
		img.tabIndex = 0;
		img.setAttribute('role', 'button');
		img.setAttribute('aria-label', 'Agrandir : ' + (img.alt || 'image ' + (i + 1)));
		img.addEventListener('click', function () { montre(i); d.showModal(); });
		img.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); img.click(); } });
	});
	if (images.length < 2) { d.querySelectorAll('[data-pas]').forEach(function (b) { b.hidden = true; }); }
	d.addEventListener('click', function (e) {
		var pas = e.target.getAttribute('data-pas');
		if (pas) { montre(n + Number(pas)); } else if (e.target !== vue && !e.target.classList.contains('loupe-barre')) { d.close(); }
	});
	d.addEventListener('keydown', function (e) {
		if (e.key === 'ArrowRight') { montre(n + 1); } else if (e.key === 'ArrowLeft') { montre(n - 1); }
	});
})();
