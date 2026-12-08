document.addEventListener('DOMContentLoaded', function () {
  const photo = document.getElementById('photo');
  const apercu = document.getElementById('apercu');
  const nom = document.getElementById('photoNom');
  const erreur = document.getElementById('photoErreur');
  const tailleMax = parseInt(photo.getAttribute('data-taille-max'), 10);
  const formats = ['image/jpeg', 'image/png'];
  const srcInitiale = apercu.getAttribute('src');
  const nomInitial = nom.textContent;

  function restaurer() {
    if (srcInitiale) apercu.src = srcInitiale;
    apercu.hidden = !srcInitiale;
    nom.textContent = nomInitial;
  }

  photo.addEventListener('change', function () {
    const fichier = photo.files[0];
    restaurer();
    if (!fichier) {
      photo.setCustomValidity('');
      erreur.textContent = 'Choisissez une photo de la chambre.';
      return;
    }
    let message = '';
    if (formats.indexOf(fichier.type) === -1) message = 'La photo doit être au format JPG ou PNG.';
    else if (fichier.size > tailleMax) message = 'La photo dépasse 2 Mo.';
    photo.setCustomValidity(message);
    if (message) {
      erreur.textContent = message;
      photo.closest('form').classList.add('was-validated');
      return;
    }
    nom.textContent = fichier.name;
    const lecteur = new FileReader();
    lecteur.addEventListener('load', function () {
      apercu.src = lecteur.result;
      apercu.hidden = false;
    });
    lecteur.readAsDataURL(fichier);
  });
});
