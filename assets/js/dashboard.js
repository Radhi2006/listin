function toggleSelectAll(master){
  const checks = document.querySelectorAll('.row-check');
  checks.forEach(c => c.checked = master.checked);
}

function confirmBulkDelete(){
  return confirm("Hapus semua tugas yang dipilih?");
}
