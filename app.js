async function loadPayments() {
  const tableBody = document.getElementById("payments");
  if (!tableBody) return;

  try {
    const response = await fetch("api.php?payments=1");
    const payments = await response.json();
    if (!response.ok) throw new Error(payments.error || "Gabim në pagesat");

    const pendingCount = document.getElementById("pendingPaymentCount");
    const paidCount = document.getElementById("paidPaymentCount");
    if (pendingCount) {
      pendingCount.textContent =
        payments.filter((payment) => payment.payment_status === "awaiting_approval").length;
    }
    if (paidCount) {
      paidCount.textContent =
        payments.filter((payment) => payment.payment_status === "paid").length;
    }

    tableBody.innerHTML = "";
    payments.forEach((payment) => {
      const statusLabels = {
        awaiting_approval: "Në pritje",
        paid: "Aprovuar",
        rejected: "Refuzuar"
      };
      const statusClasses = {
        awaiting_approval: "status-pending",
        paid: "status-paid",
        rejected: "status-rejected"
      };
      const row = document.createElement("tr");
      row.innerHTML = `
        <td>
          <strong>${escapeHtml(payment.emri)}</strong>
          <span class="table-subtext">${escapeHtml(payment.email)}</span>
        </td>
        <td>${escapeHtml(payment.selected_activity || "-")}</td>
        <td><strong>${payment.paid_amount ? escapeHtml(payment.paid_amount) + " €" : "-"}</strong></td>
        <td>${escapeHtml(payment.payment_reference || "-")}</td>
        <td><span class="payment-status ${statusClasses[payment.payment_status]}">${statusLabels[payment.payment_status]}</span></td>
        <td class="payment-actions">
          ${payment.payment_status === "awaiting_approval"
            ? `<button type="button" class="approve-payment" data-payment-action="approve" data-user-id="${payment.id}">Aprovo</button>
               <button type="button" class="reject-payment" data-payment-action="reject" data-user-id="${payment.id}">Refuzo</button>`
            : `<span class="action-complete">Përfunduar</span>`}
        </td>`;
      tableBody.appendChild(row);
    });
  } catch (error) {
    const paymentMessage = document.getElementById("paymentMessage");
    if (paymentMessage) paymentMessage.textContent = error.message;
  }
}

async function loadMembers() {
  try {
    const response = await fetch("api.php");
    const data = await response.json();
    if (!response.ok) throw new Error(data.error || "Gabim ne marrjen e te dhenave");

    const tableBody = document.getElementById("members");
    const membership = document.getElementById("membership");
    if (membership) {
      const member = data.member;
      if (!member) {
        membership.innerHTML = `
          <section class="profile-empty">
            <p class="eyebrow">Profili im</p>
            <h1>Përshëndetje</h1>
            <p>Nuk u gjet informacion anëtarësimi për këtë llogari.</p>
          </section>`;
        return;
      }

      const firstName = member.emri.trim().split(/\s+/)[0];
      const expiration = member.expiration_date
        ? new Date(member.expiration_date + "T00:00:00")
        : null;
      const isExpired = expiration ? expiration < new Date() : false;
      const statusText = isExpired ? "Ka skaduar" : "Aktiv";
      const statusClass = isExpired ? "status-expired" : "status-active";
      const startDate = formatDate(member.start_date);
      const expirationDate = formatDate(member.expiration_date);
      const paymentPaid = member.payment_status === "paid";
      const paymentPending = member.payment_status === "awaiting_approval";
      const paymentRejected = member.payment_status === "rejected";

      membership.innerHTML = `
        <div class="profile-welcome">
          <div>
            <p class="eyebrow">Profili im</p>
            <h1>Përshëndetje, ${escapeHtml(firstName)}!</h1>
            <p>Mirë se erdhe në panelin tënd të anëtarësimit.</p>
          </div>
          <span class="member-badge">Anëtar i Fitnes Pro</span>
        </div>

        <div class="profile-layout">
          <section class="membership-overview">
            <div class="overview-heading">
              <div>
                <p>Plani aktual</p>
                <h2>${escapeHtml(member.plan)}</h2>
              </div>
              <span class="membership-status ${statusClass}">
                <span></span>${statusText}
              </span>
            </div>

            <div class="membership-dates">
              <div>
                <span>Fillon</span>
                <strong>${startDate || "Nuk është caktuar"}</strong>
              </div>
              <div>
                <span>Përfundon</span>
                <strong>${expirationDate || "Nuk është caktuar"}</strong>
              </div>
            </div>
            <div class="profile-payment-status">
              <div>
                <span>Pagesa mujore</span>
                <strong>${paymentPaid
                  ? `Paguar${member.paid_amount ? " - " + escapeHtml(member.paid_amount) + " €" : ""}`
                  : paymentPending
                    ? "Në pritje të aprovimit"
                    : paymentRejected
                      ? "Refuzuar"
                      : "Pritet"}</strong>
              </div>
              ${paymentPaid || paymentPending
                ? ""
                : `<a class="pay-online-button" href="payment.php">Paguaj online</a>`}
            </div>
          </section>

          <aside class="profile-aside">
            <section class="profile-section">
              <h2>Informacion personal</h2>
              <dl>
                <div>
                  <dt>Emri i plotë</dt>
                  <dd>${escapeHtml(member.emri)}</dd>
                </div>
                <div>
                  <dt>Email</dt>
                  <dd>${escapeHtml(member.email || "-")}</dd>
                </div>
                <div>
                  <dt>Telefoni</dt>
                  <dd>${escapeHtml(member.telefoni)}</dd>
                </div>
              </dl>
            </section>

            <section class="profile-section help-section">
              <h2>Ndihmë</h2>
              <p>Për ndryshim të planit ose pyetje rreth anëtarësimit, kontakto administratorin.</p>
              ${data.admin_email
                ? `<a class="contact-link" href="mailto:${escapeHtml(data.admin_email)}">Kontakto administratorin</a>`
                : `<span class="contact-link disabled-link">Kontakti i administratorit nuk është i disponueshëm</span>`}
            </section>
          </aside>
        </div>

        <section class="activity-section" aria-labelledby="activityTitle">
          <div class="activity-heading">
            <div>
              <p class="eyebrow">Programet tona</p>
              <h2 id="activityTitle">Zgjidh Aktivitetin Tënd</h2>
            </div>
            ${member.selected_activity
              ? `<p class="selected-summary">Zgjedhja juaj: <strong>${escapeHtml(member.selected_activity)}</strong></p>`
              : `<p class="selected-summary">Aktivitet i pazgjedhur</p>`}
          </div>

          <div class="activity-grid">
            ${activityCard(
              "Fitness & Gym",
              "Për trajnime të lira, studio të pajisura dhe një ritëm që përputhet me orarin tënd.",
              "15 €/muaj",
              "https://images.unsplash.com/photo-1534438327276-14e5300c3a48?auto=format&fit=crop&w=900&q=85",
              member.selected_activity
            )}
            ${activityCard(
              "Group Training",
              "Trajnime energjike në grup për motivim, disiplinë dhe përparim të vazhdueshëm.",
              "25 €/muaj",
              "https://images.unsplash.com/photo-1517836357463-d25dfeac3438?auto=format&fit=crop&w=900&q=85",
              member.selected_activity
            )}
            ${activityCard(
              "Personal Training",
              "Program individual me trajner personal dhe plan të përshtatur për objektivat e tua.",
              "45 €/muaj",
              "https://images.unsplash.com/photo-1571019613454-1cb2f99b2d8b?auto=format&fit=crop&w=900&q=85",
              member.selected_activity
            )}
          </div>
        </section>`;

      document.querySelectorAll(".activity-select").forEach((button) => {
        button.addEventListener("click", async () => {
          button.disabled = true;
          try {
            const response = await fetch("api.php", {
              method: "POST",
              headers: { "Content-Type": "application/json" },
              body: JSON.stringify({
                action: "select_activity",
                activity: button.dataset.activity
              })
            });
            const result = await response.json();
            if (!response.ok) throw new Error(result.error || "Zgjedhja dështoi");
            await loadMembers();
          } catch (error) {
            alert(error.message);
            button.disabled = false;
          }
        });
      });
      return;
    }

    tableBody.innerHTML = "";
    const memberCount = document.getElementById("memberCount");
    if (memberCount) memberCount.textContent = data.length;
    data.forEach((member) => {
      const row = document.createElement("tr");
      row.innerHTML = `
        <td>${escapeHtml(member.emri)}</td>
        <td>${escapeHtml(member.telefoni)}</td>
        <td>${escapeHtml(member.email || "")}</td>
        <td>${escapeHtml(member.plan)}</td>
        <td class="actions">
          <button class="edit" type="button" data-action="edit" data-id="${member.id}">Ndrysho</button>
          <button class="delete" type="button" data-action="delete" data-id="${member.id}">Fshi</button>
        </td>
      `;
      tableBody.appendChild(row);
    });
  } catch (error) {
    const message = document.getElementById("message");
    if (message) message.textContent = error.message;
  }
}

const form = document.getElementById("memberForm");
if (form) form.addEventListener("submit", async (event) => {
  event.preventDefault();
  const id = document.getElementById("id").value;
  const payload = {
    id: id ? Number(id) : undefined,
    emri: document.getElementById("emri").value.trim(),
    telefoni: document.getElementById("telefoni").value.trim(),
    email: document.getElementById("email").value.trim(),
    plan: document.getElementById("plan").value
  };

  try {
    const response = await fetch("api.php", {
      method: id ? "PUT" : "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(payload)
    });
    const data = await response.json();
    if (!response.ok) throw new Error(data.error || "Operacioni deshtoi");
    resetForm();
    document.getElementById("message").textContent = "";
    await loadMembers();
  } catch (error) {
    document.getElementById("message").textContent = error.message;
  }
});

const tableBody = document.getElementById("members");
if (tableBody) tableBody.addEventListener("click", async (event) => {
  const button = event.target.closest("button");
  if (!button) return;

  if (button.dataset.action === "edit") {
    const row = button.closest("tr");
    document.getElementById("id").value = button.dataset.id;
    document.getElementById("emri").value = row.cells[0].textContent;
    document.getElementById("telefoni").value = row.cells[1].textContent;
    document.getElementById("email").value = row.cells[2].textContent;
    document.getElementById("plan").value = row.cells[3].textContent;
    document.getElementById("formTitle").textContent = "Ndrysho anetarin";
    document.getElementById("submitBtn").textContent = "Ruaj";
    document.getElementById("cancelBtn").hidden = false;
  }

  if (button.dataset.action === "delete" && confirm("A deshironi ta fshini anetarin?")) {
    try {
      const response = await fetch(`api.php?id=${encodeURIComponent(button.dataset.id)}`, {
        method: "DELETE"
      });
      const data = await response.json();
      if (!response.ok) throw new Error(data.error || "Fshirja deshtoi");
      await loadMembers();
    } catch (error) {
      message.textContent = error.message;
    }
  }
});

const cancelBtn = document.getElementById("cancelBtn");
if (cancelBtn) cancelBtn.addEventListener("click", resetForm);

const paymentTable = document.getElementById("payments");
if (paymentTable) paymentTable.addEventListener("click", async (event) => {
  const button = event.target.closest("button[data-payment-action]");
  if (!button) return;

  const action = button.dataset.paymentAction;
  const userId = button.dataset.userId;
  const confirmed = action === "approve"
    ? confirm("A dëshironi të aprovoni këtë pagesë?")
    : confirm("A dëshironi të refuzoni këtë pagesë?");
  if (!confirmed) return;

  button.disabled = true;
  try {
    const response = await fetch("api.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({
        action: "review_payment",
        user_id: Number(userId),
        decision: action
      })
    });
    const result = await response.json();
    if (!response.ok) throw new Error(result.error || "Veprimi dështoi");
    await loadPayments();
  } catch (error) {
    const paymentMessage = document.getElementById("paymentMessage");
    if (paymentMessage) paymentMessage.textContent = error.message;
  }
});

function resetForm() {
  form.reset();
  document.getElementById("id").value = "";
  const submitBtn = document.getElementById("submitBtn");
  const cancelBtn = document.getElementById("cancelBtn");
  const formTitle = document.getElementById("formTitle");
  submitBtn.textContent = "Shto";
  cancelBtn.hidden = true;
  formTitle.textContent = "Shto anetar te ri";
}

function escapeHtml(value) {
  const element = document.createElement("div");
  element.textContent = value;
  return element.innerHTML;
}

function activityCard(name, description, price, image, selectedActivity) {
  const selected = selectedActivity === name;
  const selectionLocked = Boolean(selectedActivity);
  return `
    <article class="activity-card ${selected ? "activity-selected" : ""}">
      <div class="activity-image-wrap">
        <img class="activity-image" src="${image}" alt="${escapeHtml(name)}" loading="lazy">
        ${selected ? '<span class="activity-selected-label">Aktiviteti yt</span>' : ""}
      </div>
      <div class="activity-content">
        <h3>${escapeHtml(name)}</h3>
        <p>${escapeHtml(description)}</p>
        <div class="activity-footer">
          <strong>${escapeHtml(price)}</strong>
          <button type="button" class="activity-select" data-activity="${escapeHtml(name)}"
            ${selectionLocked ? "disabled" : ""}>
            ${selected ? "Zgjedhur" : selectionLocked ? "Zgjedhja e kryer" : "Zgjidh këtë aktivitet"}
          </button>
        </div>
      </div>
    </article>`;
}

function formatDate(value) {
  if (!value) return "";
  const date = new Date(value + "T00:00:00");
  if (Number.isNaN(date.getTime())) return "";
  return new Intl.DateTimeFormat("sq-AL", {
    day: "2-digit",
    month: "long",
    year: "numeric"
  }).format(date);
}

loadMembers();
loadPayments();
