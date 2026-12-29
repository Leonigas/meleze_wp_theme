(function () {
	var nav = document.querySelector('.menu.large'), plus = nav && nav.querySelector('.plus');
	if (!plus) { return; }
	var liste = plus.querySelector('div'), titre = plus.querySelector('summary');
	var liens = [].slice.call(nav.children).filter(function (e) { return e !== plus; });
	function ranger() {
		if (!nav.offsetWidth) { return; }
		liens.forEach(function (a) { nav.insertBefore(a, plus); });
		plus.hidden = true;
		if (nav.lastElementChild === plus && !deborde()) { return; }
		plus.hidden = false;
		for (var i = liens.length - 1; i > 0 && deborde(); i--) { liste.insertBefore(liens[i], liste.firstChild); }
		titre.classList.toggle('ici', !!liste.querySelector('[aria-current]'));
	}
	function deborde() {
		var dernier = plus.hidden ? liens[liens.length - 1] : plus;
		return dernier.offsetTop > liens[0].offsetTop + 4;
	}
	ranger();
	window.addEventListener('resize', ranger);
	if (document.fonts && document.fonts.ready) { document.fonts.ready.then(ranger); }
	document.addEventListener('click', function (e) { if (!plus.contains(e.target)) { plus.open = false; } });
	plus.addEventListener('keydown', function (e) { if (e.key === 'Escape') { plus.open = false; titre.focus(); } });
})();
