import './style.scss';

export default (element) => {
    let form = (element && element.children && element.children[0] && element.children[0].children && element.children[0].children[0]) ? element.children[0].children[0] : document.getElementById('tainacan-search-bar-block');
    if (form) {
        form.addEventListener('submit', ((e) => {
            e.preventDefault();
            let input = (form.firstElementChild && form.firstElementChild.nodeName == 'INPUT') ? form.firstElementChild : document.getElementById('tainacan-search-bar-block_input');
            if (input) {
                const value = input.value.trim();
                if (!value)
                    return;

                const param = form.getAttribute('data-queryparam') || 's';
                if (form.getAttribute('data-update-current-page') === 'true') {
                    const currentUrl = new URL(window.location.href);
                    currentUrl.searchParams.set(param, value);
                    currentUrl.searchParams.delete('paged');
                    window.history.replaceState(window.history.state, '', currentUrl.href);
                    window.dispatchEvent(new CustomEvent('tainacan:search-update', {
                        detail: { param, value }
                    }));
                } else {
                    const destination = new URL(e.target.action, window.location.href);
                    destination.searchParams.set(param, value);
                    window.location.href = destination.href;
                }
                return;
            }
        })); 
    } 
}