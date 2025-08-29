<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
  <meta charset="UTF-8">
  <title>Categories Management</title>
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body{background:#f7f9fb}
    .card{border:none; box-shadow:0 6px 20px rgba(0,0,0,.06); border-radius:1rem}
    .tree ul{list-style:none; padding-inline-start:1rem}
    .tree li{margin:.25rem 0}
    .pointer{cursor:pointer}
  </style>
</head>
<body class="p-3">

<div class="container-fluid">
  <div class="row g-3">
    <!-- Tree -->
    <div class="col-lg-4">
      <div class="card h-100">
        <div class="card-header fw-bold">Categories</div>
        <div class="card-body tree" id="treeBox">Loading…</div>
      </div>
    </div>

    <!-- Table -->
    <div class="col-lg-9">
      <div class="card">
        <div class="card-header d-flex flex-wrap gap-2 align-items-center">
          <button id="btnAdd" class="btn btn-primary">Add Category</button>
          <button id="btnDeleteSelected" class="btn btn-danger">Delete Selected</button>

          <div class="ms-auto d-flex gap-2">
            <input id="search" class="form-control" placeholder="Search by name…">
            <button id="btnSearch" class="btn btn-outline-secondary">Search</button>
            <select id="perPage" class="form-select" style="width:120px">
              <option value="5">5</option>
              <option value="10" selected>10</option>
              <option value="20">20</option>
            </select>
          </div>
        </div>

        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th><input type="checkbox" id="checkAll"></th>
                  <th>#</th>
                  <th>Name</th>
                  <th>Parent</th>
                  <th>Created At</th>
                  <th class="text-center">Actions</th>
                </tr>
              </thead>
              <tbody id="tableBody"></tbody>
            </table>
          </div>
        </div>

        <div class="card-footer">
          <div class="d-flex flex-wrap gap-2 align-items-center" id="paginationBox"></div>
          <div class="ms-auto small text-muted" id="rangeText"></div>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="catModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="modalTitle">Loading…</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">Loading…</div>
    </div>
  </div>
</div>


<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
const csrf = $('meta[name="csrf-token"]').attr('content');
$.ajaxSetup({
  headers: { 'X-CSRF-TOKEN': csrf, 'Accept':'application/json' }
});

let state = {
  page: 1,
  perPage: 10,
  search: '',
  parent_id: null
};

const modal = new bootstrap.Modal('#catModal');

function fetchList(){
  $('#tableBody').html(`<tr><td colspan="6" class="text-center py-4">Loading…</td></tr>`);
  $.get('/api/categories', state, (res)=>{
    renderTable(res.data);
    renderPagination(res.meta);
    $('#rangeText').text(res.meta.total
      ? `Showing ${res.meta.from}–${res.meta.to} of ${res.meta.total}`
      : `No data available`);
    fillParentSelect();
  });
}

function renderTable(rows){
  const startIndex = (state.page - 1) * state.perPage;
  const tr = rows.map((r, i)=>`
    <tr>
      <td><input type="checkbox" class="rowCheck" value="${r.id}"></td>
      <td>${startIndex + i + 1}</td>
      <td>${escapeHtml(r.name)}</td>
      <td>${r.parent_name ?? 'Main'}</td>
      <td>${new Date(r.created_at).toLocaleString()}</td>
      <td class="text-center">
        <button class="btn btn-sm btn-outline-primary me-1"
                onclick="openEdit(${r.id}, '${escapeHtml(r.name)}', ${r.parent_id ?? 'null'})">Edit</button>
        <button class="btn btn-sm btn-outline-danger" onclick="deleteOne(${r.id})">Delete</button>
      </td>
    </tr>
  `).join('');
  $('#tableBody').html(tr || `<tr><td colspan="6" class="text-center py-4">No results</td></tr>`);
}

function renderPagination(meta){
  const box = $('#paginationBox').empty();
  function btn(label, page, disabled=false, active=false){
    const b = $(`<button class="btn ${active?'btn-primary':'btn-outline-primary'} btn-sm">${label}</button>`);
    if(disabled || active){ b.prop('disabled', true); }
    else { b.on('click', ()=>{ state.page = page; fetchList(); }); }
    box.append(b);
  }
  btn('First', 1, meta.page===1);
  btn('Prev', Math.max(1, meta.page-1), meta.page===1);

  const start = Math.max(1, meta.page-2);
  const end   = Math.min(meta.lastPage, meta.page+2);
  for(let p=start; p<=end; p++) btn(p, p, false, p===meta.page);

  btn('Next', Math.min(meta.lastPage, meta.page+1), meta.page===meta.lastPage || meta.lastPage===0);
  btn('Last', meta.lastPage, meta.page===meta.lastPage || meta.lastPage===0);
}

function fillParentSelect(){
  $.get('/api/categories', {page:1, perPage:1000, search:''}, (res)=>{
    const opts = [`<option value="">— None —</option>`]
      .concat(res.data.map(c=>`<option value="${c.id}">${escapeHtml(c.name)} (#${c.id})</option>`));
    $('#catParent').html(opts.join(''));
  });
}

function fetchTree(){
  $('#treeBox').text('Loading…');
  $.get('/api/categories/tree', (res)=>{
    $('#treeBox').html(buildTreeHtml(res.data));
    $('#treeBox').find('[data-id]').on('click', function(){
      const id = $(this).data('id');
      state.parent_id = id;
      state.page = 1;
      fetchList();
    });
  });
}
function buildTreeHtml(nodes){
  if(!nodes || !nodes.length) return '<div class="text-muted">No categories</div>';
  const ul = nodes.map(n=>`
    <li>
      <span class="pointer" data-id="${n.id}" title="Show sub items"> ${escapeHtml(n.name)}</span>
      ${n.children?.length ? `<ul>${buildTreeHtml(n.children)}</ul>` : ''}
    </li>`).join('');
  return `<ul>${ul}</ul>`;
}
// Add
$('#btnAdd').on('click', ()=>{
  $.get('/categories/create', (html)=>{
    $('#catModal .modal-body').html(html);
    $('#modalTitle').text('Add Category');
    modal.show();
  });
});

// Edit
function openEdit(id){
  $.get(`/categories/${id}/edit`, (html)=>{
    $('#catModal .modal-body').html(html);
    $('#modalTitle').text('Edit Category');
    modal.show();
  });
}

// Submit (Create + Update)
$('body').on('submit', '#catForm', function(e){
  e.preventDefault();

  const form = $(this);
  const id = form.find('input[name="id"]').val();
  const payload = {
    name: form.find('input[name="name"]').val().trim(),
    parent_id: form.find('select[name="parent_id"]').val() || null
  };

  if(!payload.name){ alert('Name is required'); return; }

  if(id){
    // Update
    $.ajax({
      url: `/api/categories/${id}`,
      method: 'PUT',
      data: payload,
      success: ()=>{
        modal.hide();
        fetchTableOnly(); // refresh table only
        fetchTree();
      },
      error: (xhr)=> alert(xhr.responseJSON?.message || 'Error updating category')
    });
  } else {
    // Create
    $.post('/api/categories', payload, ()=>{
      modal.hide();
      state.page = 1;
      fetchTableOnly();
      fetchTree();
    }).fail(xhr=> alert(xhr.responseJSON?.message || 'Error adding category'));
  }
});

function fetchTableOnly(){
  $('#tableBody').html(`<tr><td colspan="6" class="text-center py-4">Loading…</td></tr>`);
  $.get('/api/categories', state, (res)=>{
    renderTable(res.data);
    renderPagination(res.meta);
    $('#rangeText').text(res.meta.total
      ? `Showing ${res.meta.from}–${res.meta.to} of ${res.meta.total}`
      : `No data available`);
  });
}


$('#catForm').on('submit', function(e){
  e.preventDefault();
  const id = $('#catId').val();
  const payload = { name: $('#catName').val().trim(), parent_id: $('#catParent').val() || null };

  if(!payload.name){ alert('Name is required'); return; }

  if(id){
    $.ajax({
      url: `/api/categories/${id}`,
      method: 'PUT',
      data: payload,
      success: ()=>{ modal.hide(); fetchList(); fetchTree(); },
      error: (xhr)=> alert(xhr.responseJSON?.message || 'Error updating category')
    });
  } else {
    $.post('/api/categories', payload, ()=>{ modal.hide(); state.page = 1; fetchList(); fetchTree(); })
     .fail(xhr=> alert(xhr.responseJSON?.message || 'Error adding category'));
  }
});

function deleteOne(id){
  if(!confirm('Confirm deleting this category?')) return;
  $.ajax({ url:`/api/categories/${id}`, method:'DELETE',
    success: ()=>{ fetchList(); fetchTree(); },
    error: ()=> alert('Delete failed')
  });
}

$('#btnDeleteSelected').on('click', ()=>{
  const ids = $('.rowCheck:checked').map((_,el)=> +el.value).get();
  if(!ids.length) return alert('Select items to delete');
  if(!confirm('Confirm deleting selected items?')) return;
  $.ajax({
    url:'/api/categories', method:'DELETE', data:{ ids },
    success: ()=>{ fetchList(); fetchTree(); $('#checkAll').prop('checked', false); },
    error: ()=> alert('Bulk delete failed')
  });
});

$('#btnSearch').on('click', function(){
  state.search = $('#search').val();
  state.page = 1;
  fetchTableOnly(); // Refresh للجدول بس
});


$('#perPage').on('change', function(){
  state.perPage = +$(this).val();
  state.page = 1;
  fetchList(); // only refresh table
});
$('#checkAll').on('change', function(){
  $('.rowCheck').prop('checked', this.checked);
});

$('.card-header.fw-bold').on('dblclick', ()=>{
  state.parent_id = null; state.page=1; fetchList(); // only refresh table
});

function escapeHtml(s){ return s.replace(/[&<>"']/g, m=>({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[m])); }

$(function(){
  state.perPage = +$('#perPage').val();
  fetchList();
  fetchTree();
});
</script>
</body>
</html>
