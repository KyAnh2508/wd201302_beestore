<form class="store-search" method="get"<?= isset($adminRoute) ? ' action="' . $escape($url($adminRoute)) . '"' : '' ?>>
    <div class="field">
        <label for="store-search"><?= $escape($searchLabel ?? 'Tìm theo tên sản phẩm') ?></label>
        <input class="input" id="store-search" type="search" name="q" value="<?= $escape($query) ?>">
    </div>
    <button class="btn" type="submit">Tìm kiếm</button>
</form>
