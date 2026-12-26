<?php

namespace App\Http\Livewire;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class Users extends Component
{
    use WithFileUploads;
    use WithPagination;

    protected $paginationTheme = 'bootstrap';
    protected $listeners = ['deleteConfirmed' => 'delete'];
    public $search;
    public $orderBy = 'ASC';
    public $perPage = 5;
    public $from, $to;
    public $user;
    public $user_id , $name, $email, $password, $password_confirmation, $photo, $db_photo, $role = 'user';
    public $selectedRows = [];
    public $selectPageRows = false;

    public function boot(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
    }


    public function resetInput()
    {
        $this->name = '';
        $this->email = '';
        $this->password = '';
        $this->password_confirmation = '';
        $this->photo = '';
        $this->role = 'user';
    }

    public function addNew()
    {
        $this->resetInput();
    }



    public function create()
    {
        $validate = $this->validate([
            'name' => 'required|string|max:55',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|min:8',
            'password_confirmation' => 'required|same:password',
            'role' => 'required|in:admin,user',
        ]);

        if($this->photo) {
            $avatar = $this->photo->getClientOriginalName();
            Storage::putFileAs('/public/avatars', $this->photo, $avatar);
            $validate['avatar'] = $avatar;
        }

        $validate['password'] = bcrypt($validate['password']);

        User::create($validate);
        $this->dispatch('close-modal', message: 'пользователь создан успешно!');
        $this->resetInput();

    }


    public function closeModal()
    {
        $this->resetInput();
    }


    public function edit(int $id)
    {
        $this->resetInput();
        $user = User::findOrFail($id);
        $this->user = $user;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->db_photo = $user->avatar_url;
        $this->role = $user->role;
    }



    public function update()
    {
        $validate = $this->validate([
            'name' => 'required|string|max:55',
            'email' => 'required|string|email|max:255|unique:users,email,'.$this->user->id,
            'role' => 'required|in:admin,user',
        ]);

        DB::transaction(function () use ($validate) {
            $admins = User::where('role', 'admin')->lockForUpdate()->get();
            $user = User::findOrFail($this->user->id);
            if ($user->isAdmin() && $validate['role'] === 'user' && $admins->count() === 1) {
                throw ValidationException::withMessages(['role' => 'Нельзя снять роль с последнего администратора.']);
            }
            $user->update($validate);
        });

        if ($this->photo) {
            $user = User::findOrFail($this->user->id);
            $oldAvatar = $user->avatar;
            $avatar = $this->photo->getClientOriginalName();
            if (!Storage::putFileAs('/public/avatars', $this->photo, $avatar)) {
                throw new \RuntimeException('Avatar upload failed.');
            }
            $user->update(['avatar' => $avatar]);
            if ($oldAvatar && $oldAvatar !== $avatar) {
                Storage::disk('avatars')->delete($oldAvatar);
            }
        }
        $this->dispatch('hide-edit-modal', message: 'пользователь обновлено успешно!');
        $this->resetInput();

    }


    public function deleteConfirm(int $id)
    {
        $this->user = $id;
        $this->dispatch('delete-confirm');
    }



    public function delete()
    {
       $user = User::findOrFail($this->user);
       abort_if($user->isAdmin(), 403);
       abort_if($user->debtors()->exists() || $user->transactions()->exists(), 409);
       $user->delete();
       $this->dispatch('deleted', message: 'пользователь удалено успешно!');
    }

    public function updatedSelectPageRows($value)
    {
        if($value) {
            $this->selectedRows = $this->users->getCollection()->where('role', 'user')->pluck('id')->map(function ($id) {
                return (string) $id;
            });
        }
        else {
            $this->reset(['selectedRows', 'selectPageRows']);
        }

    }

    public function getUsersProperty()
    {
       return User::when($this->search, function($query, $search) {
            $query->where('name', 'like', '%'. $search.'%');
        })->select(['id', 'avatar', 'name', 'email', 'role', 'created_at'])
        ->orderBy('id', $this->orderBy)->paginate($this->perPage);

    }

    public function deleteSelectedRows()
    {
        abort_if(User::whereIn('id', $this->selectedRows)->where('role', 'admin')->exists(), 403);
        abort_if(User::whereIn('id', $this->selectedRows)->where(function ($users) {
            $users->whereHas('debtors')->orWhereHas('transactions');
        })->exists(), 409);
        User::whereIn('id', $this->selectedRows)->delete();
        $this->dispatch('deleted', message: 'все выбранные пользователи удалены.');
        $this->reset(['selectPageRows', 'selectedRows']);
    }

    public function render()
    {
        $users = $this->users;
        return view('livewire.users.users', ['users' => $users]);
    }

}
