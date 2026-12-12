              <div>
                <label for="checkout-os" class="block font-bold text-[var(--text-secondary)] mb-1.5">سیستم‌عامل اولیه سرور:</label>
                <select id="checkout-os" name="os_template" onchange="const url = new URL(location.href); url.searchParams.set('os_template', this.value); location.href = url" class="w-full py-2.5 px-3.5 rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] text-[var(--text-primary)] focus:outline-none focus:border-[var(--accent-vivid)]">
                  <?php if (!empty($osTemplates)): ?>
                    <?php foreach ($osTemplates as $os): ?>
                      <option value="<?= htmlspecialchars($os['slug']) ?>" <?= $selectedOs === $os['slug'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($os['name']) ?><?= !empty($os['badge']) ? (' (' . htmlspecialchars($os['badge']) . ')') : '' ?>
                      </option>
                    <?php endforeach; ?>
                  <?php else: ?>
                    <option value="ubuntu-22.04">Ubuntu 22.04 LTS (توصیه شده)</option>
                    <option value="ubuntu-24.04">Ubuntu 24.04 LTS</option>
                    <option value="debian-12">Debian 12 Bookworm</option>
                    <option value="almalinux-9">AlmaLinux 9 Enterprise</option>
                    <option value="windows-2022">Windows Server 2022</option>
                  <?php endif; ?>
                </select>
              </div>
