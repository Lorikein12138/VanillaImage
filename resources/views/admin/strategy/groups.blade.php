<fieldset>
    <legend>允许使用此策略的角色组</legend>
    <div class="admin-roles">
        @foreach(\App\Models\Group::query()->get() as $role)
            <label>
                <input type="checkbox" name="groups[]" value="{{ $role->id }}"
                       @checked(isset($strategy) && $strategy->groups->contains($role->id))>
                {{ $role->name }}
            </label>
        @endforeach
    </div>
</fieldset>
