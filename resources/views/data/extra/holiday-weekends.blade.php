<div class="card mt-3">
    <form class="card-body d-flex gap-2" method="post" action="/admin/holiday/weekends">
        @csrf
        <label>Dari <input type="date" name="from" required class="form-control"></label>
        <label>Sampai <input type="date" name="to" required class="form-control"></label>
        <button class="btn btn-outline-primary">Tambahkan Sabtu &amp; Minggu</button>
    </form>
</div>
