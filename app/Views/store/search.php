<form class="store-search" method="get">
    <div class="field">
        <label for="product-search">Tìm theo tên sản phẩm</label>
        <input class="input" id="product-search" type="search" name="q" value="<?= $escape($query) ?>">
    </div>
    <button class="btn" type="submit">Tìm kiếm</button>
</form>
