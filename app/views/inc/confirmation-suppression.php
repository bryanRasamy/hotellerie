  <div class="modal fade" id="confirmDelete" tabindex="-1" aria-labelledby="confirmDeleteTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-body d-flex gap-3 p-4">
          <span class="fob fob-lg fob-maintenance"><i class="bi bi-trash3"></i></span>
          <div>
            <h2 class="h3 mb-2" id="confirmDeleteTitle">Supprimer <span data-cd-name></span> ?</h2>
            <p class="text-body-secondary mb-3" data-cd-text></p>
            <div class="alert alert-warning py-2 mb-0 small" data-cd-linked hidden><i class="bi bi-link-45deg"></i><span></span></div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Annuler</button>
          <button type="button" class="btn btn-danger" data-cd-ok><i class="bi bi-trash3"></i>Supprimer</button>
        </div>
      </div>
    </div>
  </div>
