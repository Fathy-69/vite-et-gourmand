(() => {
  const form = document.getElementById('filtres-menus');
  const liste = document.getElementById('liste-menus');
  const statut = document.getElementById('statut-filtres');

  if (!form || !liste || !statut) return;

  let delai;
  let controleurRequete = null;

  function formatPrix(valeur) {
    const num = Number(valeur);
    if (Number.isNaN(num)) return String(valeur ?? '');
    return new Intl.NumberFormat('fr-FR', {
      style: 'currency',
      currency: 'EUR',
    }).format(num);
  }

  function creerCarteMenu(m) {
    const article = document.createElement('article');
    article.className = 'carte-menu';

    const titre = document.createElement('h2');
    titre.textContent = m.titre ?? '';

    const meta = document.createElement('p');
    meta.className = 'meta-menu';
    meta.textContent = `Thème : ${m.theme ?? ''} · Régime : ${m.regime ?? ''}`;

    const description = document.createElement('p');
    description.textContent = m.description ?? '';

    const prix = document.createElement('p');
    prix.className = 'prix';
    prix.textContent = `${formatPrix(m.prix_min)} pour ${Number(m.nb_personnes_min)} personnes minimum`;

    const lienParagraphe = document.createElement('p');
    const lien = document.createElement('a');
    lien.href = `/menu.php?id=${Number(m.id)}`;
    lien.textContent = `Voir le détail : ${m.titre ?? ''}`;
    lienParagraphe.appendChild(lien);

    article.append(titre, meta, description, prix, lienParagraphe);
    return article;
  }

  function rendreMenus(menus) {
    if (!Array.isArray(menus) || menus.length === 0) {
      liste.replaceChildren();
      statut.textContent = 'Aucun menu trouvé.';
      return;
    }

    const fragment = document.createDocumentFragment();
    for (const menu of menus) {
      fragment.appendChild(creerCarteMenu(menu));
    }
    liste.replaceChildren(fragment);

    statut.textContent = menus.length === 1
      ? '1 menu trouvé.'
      : `${menus.length} menus trouvés.`;
  }

  async function chargerMenus() {
    if (controleurRequete) {
      controleurRequete.abort();
    }
    controleurRequete = new AbortController();

    const params = new URLSearchParams();
    for (const [cle, val] of new FormData(form).entries()) {
      const propre = String(val).trim();
      if (propre !== '') {
        params.set(cle, propre);
      }
    }

    const url = `/api/menus.php${params.toString() ? `?${params}` : ''}`;

    try {
      const res = await fetch(url, {
        headers: { Accept: 'application/json' },
        signal: controleurRequete.signal,
      });
      const data = await res.json();

      if (!res.ok) {
        liste.replaceChildren();
        statut.textContent = data.erreur || 'Erreur lors du filtrage.';
        return;
      }

      rendreMenus(data);
    } catch (err) {
      if (err?.name === 'AbortError') return;
      statut.textContent = 'Impossible de charger les menus pour le moment.';
    }
  }

  function planifierChargement() {
    clearTimeout(delai);
    delai = setTimeout(chargerMenus, 300);
  }

  form.addEventListener('submit', (e) => {
    e.preventDefault();
    clearTimeout(delai);
    chargerMenus();
  });

  form.addEventListener('input', planifierChargement);

  form.addEventListener('reset', () => {
    clearTimeout(delai);
    requestAnimationFrame(() => {
      chargerMenus();
    });
  });
})();
