document.addEventListener('DOMContentLoaded', function () {
  const piece = document.getElementById('piece');
  const numero = document.getElementById('numero_piece');
  const pieceErreur = document.getElementById('pieceErreur');
  const numeroErreur = document.getElementById('numeroPieceErreur');

  function update() {
    numero.value = numero.value.toUpperCase();
    const message = piece.value === '' && numero.value.trim() !== '' ? 'Choisissez le type de la pièce d\'identité.' : '';
    piece.setCustomValidity(message);
    if (message) pieceErreur.textContent = message;
    numero.required = piece.value !== '';
    if (numero.required && numero.value.trim() === '') numeroErreur.textContent = 'Saisissez le numéro de la pièce.';
    else numeroErreur.textContent = 'De 6 à 20 chiffres ou lettres majuscules.';
  }

  piece.addEventListener('change', update);
  numero.addEventListener('input', update);
  update();
});
