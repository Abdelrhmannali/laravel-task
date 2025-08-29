<form id="catForm">
  {{-- hidden id (فاضي في حالة create) --}}
  <input type="hidden" name="id" value="{{ $category->id ?? '' }}">

  <div class="mb-3">
    <label class="form-label">Name</label>
    <input type="text" name="name" class="form-control"
           value="{{ $category->name ?? '' }}" required>
  </div>

  <div class="mb-3">
    <label class="form-label">Parent</label>
    <select name="parent_id" class="form-select">
      <option value="">— None —</option>
      @foreach($parents as $p)
        <option value="{{ $p->id }}"
          {{ (isset($category) && $category->parent_id == $p->id) ? 'selected' : '' }}>
          {{ $p->name }}
        </option>
      @endforeach
    </select>
  </div>

  <div class="modal-footer">
    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
    <button type="submit" class="btn btn-primary">Save</button>
  </div>
</form>
