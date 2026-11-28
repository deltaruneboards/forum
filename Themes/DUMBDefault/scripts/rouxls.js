const ROUXLS_VERSION = 1;

document.addEventListener('DOMContentLoaded', () => {
	if (Number(localStorage.getItem('readRouxls')) === ROUXLS_VERSION) {
		return;
	}
	if (location.pathname.startsWith('/index.php/topic,1.')) {
		localStorage.setItem('readRouxls', ROUXLS_VERSION);
		return;
	}
	document.getElementsByClassName('button_rules')[0].classList.add('unread');
});
