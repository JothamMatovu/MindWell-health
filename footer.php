<?php // includes/footer.php ?>
  </div><!-- end page-content -->
</div><!-- end main-content -->
</div><!-- end layout -->

<div class="modal-backdrop" id="emergencyModal">
  <div class="modal" style="max-width:480px">
    <div class="modal-header" style="background:linear-gradient(135deg,#ef4444,#b91c1c);color:#fff;border-radius:22px 22px 0 0">
      <h3 style="color:#fff">🆘 Emergency Support</h3>
      <button class="modal-close" onclick="closeModal('emergencyModal')" style="background:rgba(255,255,255,.2);color:#fff">✕</button>
    </div>
    <div class="modal-body">
      <p class="mb-4" style="font-size:15px">You are not alone. Help is available right now.</p>
      <div class="card mb-3" style="border-left:4px solid var(--danger)">
        <div class="card-body" style="padding:16px">
          <div class="fw-700 mb-1">🌐 International Crisis Lines</div>
          <div class="text-sm text-muted mb-1">Crisis Text Line: Text HOME to 741741</div>
          <div class="text-sm text-muted">Befrienders Worldwide: befrienders.org</div>
        </div>
      </div>
      <div class="card mb-3" style="border-left:4px solid var(--sky)">
        <div class="card-body" style="padding:16px">
          <div class="fw-700 mb-1">📞 Talk to Someone</div>
          <div class="text-sm text-muted">UG: Suicide & Crisis Lifeline — call or text <strong>988</strong></div>
          <div class="text-sm text-muted mt-1">UG: Samaritans — <strong>116 999</strong></div>
        </div>
      </div>
      <?php $u=currentUser(); if($u&&!empty($u['emergency_contact'])): ?>
      <div class="card" style="border-left:4px solid var(--success)">
        <div class="card-body" style="padding:16px">
          <div class="fw-700 mb-1">👤 Your Emergency Contact</div>
          <div class="text-sm"><?= sanitize($u['emergency_contact']) ?></div>
          <?php if(!empty($u['emergency_phone'])): ?>
          <a href="tel:<?= sanitize($u['emergency_phone']) ?>" class="btn btn-primary btn-sm mt-3">📞 Call <?= sanitize($u['emergency_phone']) ?></a>
          <?php endif; ?>
        </div>
      </div>
      <?php endif; ?>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary" onclick="closeModal('emergencyModal')">Close</button>
    </div>
  </div>
</div>

<script src="<?= APP_URL ?>/assets/js/app.js"></script>
</body>
</html>
