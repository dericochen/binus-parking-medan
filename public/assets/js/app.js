document.addEventListener("DOMContentLoaded", () => {
  // Mobile sidebar toggle
  const toggleBtn = document.querySelector("[data-sidebar-toggle]");
  const sidebar = document.querySelector("[data-sidebar]");
  if (toggleBtn && sidebar) {
    toggleBtn.addEventListener("click", () => {
      sidebar.classList.toggle("open");
    });
  }

  // Prevent double submission & show loading feedback
  document.querySelectorAll("form[data-loading]").forEach((form) => {
    form.addEventListener("submit", () => {
      const btn = form.querySelector('button[type="submit"]');
      if (btn && !btn.disabled) {
        btn.disabled = true;
        btn.dataset.originalText = btn.textContent;
        btn.textContent = form.dataset.loading || "Memproses...";
      }
    });
  });

  // Confirmation for destructive / irreversible actions
  document.querySelectorAll("form[data-confirm]").forEach((form) => {
    form.addEventListener("submit", (e) => {
      const msg = form.dataset.confirm || "Apakah Anda yakin?";
      if (!window.confirm(msg)) {
        e.preventDefault();
        const btn = form.querySelector('button[type="submit"]');
        if (btn && btn.dataset.originalText) {
          btn.disabled = false;
          btn.textContent = btn.dataset.originalText;
        }
      }
    });
  });

  // Print Center: Select all checkbox + group compatibility check
  const selectAll = document.querySelector("[data-select-all]");
  const itemChecks = Array.from(document.querySelectorAll("input[data-batch-item]"));
  const selectionInfo = document.querySelector("[data-selection-info]");

  function updateBatchSummary() {
    if (!selectionInfo) return;
    const checked = itemChecks.filter((c) => c.checked);
    if (checked.length === 0) {
      selectionInfo.textContent = "Belum ada mahasiswa dipilih.";
      return;
    }
    const groups = new Set(checked.map((c) => `${c.dataset.type}|${c.dataset.period}`));
    if (groups.size > 1) {
      selectionInfo.textContent = `${checked.length} dipilih — PERINGATAN: Jenis pengajuan dan periode harus sama dalam satu surat kolektif.`;
      selectionInfo.style.color = "var(--color-danger)";
    } else {
      selectionInfo.textContent = `${checked.length} mahasiswa dipilih dan siap dikompilasi.`;
      selectionInfo.style.color = "var(--color-accent-ink)";
    }
  }

  if (selectAll && itemChecks.length > 0) {
    selectAll.addEventListener("change", () => {
      itemChecks.forEach((c) => {
        c.checked = selectAll.checked;
      });
      updateBatchSummary();
    });
    itemChecks.forEach((c) => c.addEventListener("change", updateBatchSummary));
  }
});
