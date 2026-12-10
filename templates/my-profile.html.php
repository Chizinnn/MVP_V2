<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>My Profile | ECAR London</title>
  <link rel="icon" type="image/svg+xml" href="assets/images/ecar-favicon.svg">

  <!-- Tailwind CSS CDN -->
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            enterprise: {
              green: '#007A53',
              greenDark: '#00583B',
              greenMint: '#EDF7F0',
              black: '#11161B',
              darkSlate: '#1B252C',
              border: '#D8DCE1'
            }
          },
          fontFamily: {
            sans: ['Inter', 'Manrope', 'system-ui', 'sans-serif'],
            serif: ['Playfair Display', 'Georgia', 'serif'],
            mono: ['JetBrains Mono', 'monospace']
          }
        }
      }
    }
  </script>

  <!-- Google Fonts & External CSS -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Manrope:wght@300;400;500;600;700;800&family=Playfair+Display:ital,wght@0,600;0,700;0,800;1,600&family=JetBrains+Mono:wght@400;500;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/CSS/style.css" />
</head>
<body class="min-h-screen flex flex-col antialiased bg-[#F8F6F0] text-[#101513]">

  <main class="flex-grow w-full min-h-screen flex flex-col lg:flex-row">

      <!-- LEFT COLUMN: Full-height Sidebar (My Profile | My Bookings) -->
      <?php
        $activeTab = 'profile';
        include __DIR__ . '/partials/account-sidebar.html.php';
      ?>

      <!-- RIGHT COLUMN: Account Information Details -->
      <div class="flex-1 w-full min-w-0 px-6 sm:px-10 lg:px-14 py-8 sm:py-12 space-y-6">

        <?php if ($successMessage !== ''): ?>
          <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-xs sm:text-sm font-semibold text-emerald-800">
            <?= htmlspecialchars($successMessage) ?>
          </div>
        <?php endif; ?>

        <?php if (!empty($fieldErrors)): ?>
          <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-xs sm:text-sm font-semibold text-red-700">
            Please check the highlighted fields below and try again.
          </div>
        <?php endif; ?>

        <section class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-xs">

          <!-- Card Header: Title + Edit button on left, total trips on right -->
          <div class="flex flex-wrap items-center justify-between gap-4 pb-6 border-b border-slate-100">
            <div class="flex items-center gap-3">
              <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900">
                Account Information
              </h2>
              <button
                type="button"
                id="btnEditProfile"
                title="Edit Profile"
                class="<?= $isEditing ? 'hidden' : 'inline-flex' ?> items-center gap-1.5 px-4 py-2 rounded-full border border-slate-300 hover:border-[#007A53] hover:text-[#007A53] text-slate-700 text-sm font-bold transition cursor-pointer"
              >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536M9 11l6-6 3 3-6 6H9v-3z" />
                </svg>
                <span>Edit</span>
              </button>
            </div>

            <a
              href="activities.php"
              class="inline-flex items-center gap-2 px-4 py-2 rounded-xl border border-slate-200 bg-slate-50 hover:bg-emerald-50 hover:border-emerald-200 transition"
            >
              <span class="font-serif font-black text-2xl text-[#007A53]"><?= $bookingCount ?></span>
              <span class="text-sm font-semibold text-slate-600"><?= $bookingCount === 1 ? 'trip' : 'trips' ?></span>
            </a>
          </div>

          <!-- Card Body: Avatar on left + Profile form on right -->
          <div class="mt-6 flex flex-col md:flex-row gap-8 items-start">

            <!-- Left Avatar Block -->
            <div class="w-full md:w-52 shrink-0 flex flex-col items-center text-center space-y-3 pt-2">
              <?php $avatarInitial = strtoupper(substr($formData['full_name'] ?: 'M', 0, 1)); ?>
              <div class="w-32 h-32 rounded-full bg-[#EDF7F0] border-2 border-emerald-200 flex items-center justify-center text-5xl font-serif font-bold text-[#007A53]">
                <?= htmlspecialchars($avatarInitial) ?>
              </div>
              <div>
                <p class="text-lg font-extrabold text-slate-900">
                  <?= htmlspecialchars($formData['full_name']) ?>
                </p>
                <p class="text-sm text-slate-500 mt-0.5">
                  Joined: <?= htmlspecialchars($joinedDate) ?>
                </p>
              </div> 
            </div>

            <!-- Right Profile Details Form -->
            <form action="my-profile.php" method="POST" id="profileForm" class="flex-1 w-full space-y-5">

              <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <!-- Full Name -->
                <div class="space-y-1.5">
                  <label for="full_name" class="block text-sm font-bold uppercase tracking-wider text-slate-600">
                    Full Name <span class="text-red-600">*</span>
                  </label>
                  <input
                    type="text"
                    id="full_name"
                    name="full_name"
                    required
                    <?= $isEditing ? '' : 'disabled' ?>
                    value="<?= htmlspecialchars($formData['full_name']) ?>"
                    data-original="<?= htmlspecialchars($formData['full_name']) ?>"
                    class="profile-input enterprise-field-input w-full h-12 px-4 text-base font-semibold rounded-xl disabled:bg-slate-50 disabled:text-slate-700 <?= isset($fieldErrors['full_name']) ? 'border-red-500 bg-red-50/40' : '' ?>"
                  >
                  <?php if (isset($fieldErrors['full_name'])): ?>
                    <p class="text-sm font-semibold text-red-600"><?= htmlspecialchars($fieldErrors['full_name']) ?></p>
                  <?php endif; ?>
                </div>

                <!-- Date of Birth -->
                <div class="space-y-1.5">
                  <label for="dob" class="block text-sm font-bold uppercase tracking-wider text-slate-600">
                    Date of Birth <span class="text-red-600">*</span>
                  </label>
                  <input
                    type="text"
                    id="dob"
                    name="dob"
                    required
                    maxlength="10"
                    pattern="\d{2}/\d{2}/\d{4}"
                    <?= $isEditing ? '' : 'disabled' ?>
                    value="<?= htmlspecialchars($formData['dob']) ?>"
                    data-original="<?= htmlspecialchars($formData['dob']) ?>"
                    placeholder="DD/MM/YYYY"
                    class="profile-input enterprise-field-input w-full h-12 px-4 text-base font-semibold rounded-xl disabled:bg-slate-50 disabled:text-slate-700 <?= isset($fieldErrors['dob']) ? 'border-red-500 bg-red-50/40' : '' ?>"
                  >
                  <?php if (isset($fieldErrors['dob'])): ?>
                    <p class="text-sm font-semibold text-red-600"><?= htmlspecialchars($fieldErrors['dob']) ?></p>
                  <?php endif; ?>
                </div>
              </div>

              <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <!-- Phone Number -->
                <div class="space-y-1.5">
                  <label for="phone" class="block text-sm font-bold uppercase tracking-wider text-slate-600">
                    Phone Number <span class="text-red-600">*</span>
                  </label>
                  <input
                    type="tel"
                    id="phone"
                    name="phone"
                    required
                    <?= $isEditing ? '' : 'disabled' ?>
                    value="<?= htmlspecialchars($formData['phone']) ?>"
                    data-original="<?= htmlspecialchars($formData['phone']) ?>"
                    placeholder="07700 900123"
                    class="profile-input enterprise-field-input w-full h-12 px-4 text-base font-semibold rounded-xl disabled:bg-slate-50 disabled:text-slate-700 <?= isset($fieldErrors['phone']) ? 'border-red-500 bg-red-50/40' : '' ?>"
                  >
                  <?php if (isset($fieldErrors['phone'])): ?>
                    <p class="text-sm font-semibold text-red-600"><?= htmlspecialchars($fieldErrors['phone']) ?></p>
                  <?php endif; ?>
                </div>

                <!-- Email -->
                <div class="space-y-1.5">
                  <label for="email" class="block text-sm font-bold uppercase tracking-wider text-slate-600">
                    Email Address <span class="text-red-600">*</span>
                  </label>
                  <input
                    type="email"
                    id="email"
                    name="email"
                    required
                    <?= $isEditing ? '' : 'disabled' ?>
                    value="<?= htmlspecialchars($formData['email']) ?>"
                    data-original="<?= htmlspecialchars($formData['email']) ?>"
                    class="profile-input enterprise-field-input w-full h-12 px-4 text-base font-semibold rounded-xl disabled:bg-slate-50 disabled:text-slate-700 <?= isset($fieldErrors['email']) ? 'border-red-500 bg-red-50/40' : '' ?>"
                  >
                  <?php if (isset($fieldErrors['email'])): ?>
                    <p class="text-sm font-semibold text-red-600"><?= htmlspecialchars($fieldErrors['email']) ?></p>
                  <?php endif; ?>
                </div>
              </div>

              <!-- Address -->
              <div class="space-y-1.5">
                <label for="address" class="block text-sm font-bold uppercase tracking-wider text-slate-600">
                  Address <span class="text-red-600">*</span>
                </label>
                <input
                  type="text"
                  id="address"
                  name="address"
                  required
                  <?= $isEditing ? '' : 'disabled' ?>
                  value="<?= htmlspecialchars($formData['address']) ?>"
                  data-original="<?= htmlspecialchars($formData['address']) ?>"
                  placeholder="e.g. 221B Baker Street, London"
                  class="profile-input enterprise-field-input w-full h-12 px-4 text-base font-semibold rounded-xl disabled:bg-slate-50 disabled:text-slate-700 <?= isset($fieldErrors['address']) ? 'border-red-500 bg-red-50/40' : '' ?>"
                >
                <?php if (isset($fieldErrors['address'])): ?>
                  <p class="text-sm font-semibold text-red-600"><?= htmlspecialchars($fieldErrors['address']) ?></p>
                <?php endif; ?>
              </div>

              <!-- Credit Card Details -->
              <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
                <div class="sm:col-span-2 space-y-1.5">
                  <label for="card_number" class="block text-sm font-bold uppercase tracking-wider text-slate-600">
                    Credit Card Details <span class="text-slate-400 font-normal normal-case">(Optional)</span>
                  </label>
                  <input
                    type="text"
                    id="card_number"
                    name="card_number"
                    maxlength="19"
                    <?= $isEditing ? '' : 'disabled' ?>
                    value="<?= htmlspecialchars($formData['card_number']) ?>"
                    data-original="<?= htmlspecialchars($formData['card_number']) ?>"
                    placeholder="4242 4242 4242 4242"
                    class="profile-input enterprise-field-input w-full h-12 px-4 text-base font-semibold rounded-xl font-mono disabled:bg-slate-50 disabled:text-slate-700"
                  >
                </div>

                <div class="space-y-1.5">
                  <label for="card_expiry" class="block text-sm font-bold uppercase tracking-wider text-slate-600">
                    Expiry
                  </label>
                  <input
                    type="text"
                    id="card_expiry"
                    name="card_expiry"
                    maxlength="5"
                    <?= $isEditing ? '' : 'disabled' ?>
                    value="<?= htmlspecialchars($formData['card_expiry']) ?>"
                    data-original="<?= htmlspecialchars($formData['card_expiry']) ?>"
                    placeholder="MM/YY"
                    class="profile-input enterprise-field-input w-full h-12 px-4 text-base font-semibold rounded-xl font-mono disabled:bg-slate-50 disabled:text-slate-700"
                  >
                </div>
              </div>

              <!-- Save and Cancel buttons (visible only in Edit mode) -->
              <div id="editActions" class="<?= $isEditing ? 'flex' : 'hidden' ?> items-center gap-3 pt-4 border-t border-slate-100">
                <button
                  type="submit"
                  id="btnSaveProfile"
                  class="px-7 h-12 bg-[#007A53] hover:bg-[#00583B] text-white font-extrabold text-sm uppercase tracking-wider rounded-xl shadow-sm transition-all cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed"
                >
                  Save Changes
                </button>
                <button
                  type="button"
                  id="btnCancelEdit"
                  class="px-6 h-12 rounded-xl border border-slate-300 text-slate-700 hover:bg-slate-100 font-bold text-sm uppercase tracking-wider transition cursor-pointer"
                >
                  Cancel
                </button>
              </div>

            </form>
          </div>
        </section>

      </div>
  </main>

  <script>
    const btnEdit = document.getElementById('btnEditProfile');
    const btnCancel = document.getElementById('btnCancelEdit');
    const btnSave = document.getElementById('btnSaveProfile');
    const editActions = document.getElementById('editActions');
    const profileForm = document.getElementById('profileForm');
    const inputs = document.querySelectorAll('.profile-input');

    // [US-01b AC1] Unlock editable profile fields on Edit click.
    btnEdit.addEventListener('click', function () {
      inputs.forEach(function (input) {
        input.disabled = false;
      });
      btnEdit.classList.add('hidden');
      editActions.classList.remove('hidden');
      editActions.classList.add('flex');
      document.getElementById('full_name').focus();
    });

    // [US-01b AC3] Restore original values and re-lock fields on Cancel click.
    btnCancel.addEventListener('click', function () {
      inputs.forEach(function (input) {
        input.value = input.getAttribute('data-original') || '';
        input.disabled = true;
      });
      editActions.classList.add('hidden');
      editActions.classList.remove('flex');
      btnEdit.classList.remove('hidden');
    });

    // [US-01b AC6] Disable Save button on submit to prevent double submission.
    profileForm.addEventListener('submit', function () {
      btnSave.disabled = true;
      btnSave.textContent = 'Saving...';
    });
  </script>

</body>
</html>
