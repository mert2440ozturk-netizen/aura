<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /**
     * Sistem yöneticisine bütün yetkileri verir.
     *
     * true dönerse diğer Policy metotları çalıştırılmadan
     * işlem doğrudan kabul edilir.
     */
    public function before(User $user, string $ability): ?bool
    {
        if ($user->role?->name === 'admin') {
            return true;
        }

        return null;
    }

    /**
     * Determine whether the user can view any models.
     */

    /**
     * Kullanıcı listesini açabilir mi?
     */
    public function viewAny(User $user): bool
    {
        return $user->role?->name === 'kurum_yoneticisi';
    }

    /**
     * Determine whether the user can view the model.
     */
    /**
     * Belirli bir kullanıcıyı görüntüleyebilir mi?
     */
    public function view(User $user, User $targetUser): bool
    {
        return $user->role?->name === 'kurum_yoneticisi'
            && $this->sameDepartment($user, $targetUser);
    }

    /**
     * Determine whether the user can create models.
     */

    /**
     * Yeni kullanıcı oluşturabilir mi?
     *
     * Admin için before() metodu true döndürür.
     * Diğer roller için oluşturma kapalıdır.
     */
    public function create(User $user): bool
    {
        return false;
    }

    /**
     * Determine whether the user can update the model.
     */

    /**
     * Belirli bir kullanıcıyı güncelleyebilir mi?
     */
    public function update(User $user, User $targetUser): bool
    {
        return $user->role?->name === 'kurum_yoneticisi'
            && $this->sameDepartment($user, $targetUser)
            && $targetUser->role?->name !== 'admin';
    }

    /**
     * Determine whether the user can delete the model.
     */

    /**
     * Kullanıcıyı silebilir mi?
     *
     * Silme işlemi yalnızca admin tarafından yapılabilir.
     */
    public function delete(User $user, User $targetUser): bool
    {
        return false;
    }

    /**
     * Determine whether the user can restore the model.
     */

    /**
     * Silinen kullanıcıyı geri getirebilir mi?
     */
    public function restore(User $user, User $targetUser): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */

    /**
     * Kullanıcıyı kalıcı olarak silebilir mi?
     */
    public function forceDelete(User $user, User $targetUser): bool
    {
        return false;
    }

    /**
     * İki kullanıcının aynı departmanda olup olmadığını kontrol eder.
     */
    private function sameDepartment(
        User $user,
        User $targetUser
    ): bool {
        return $user->department_id !== null
            && $user->department_id === $targetUser->department_id;
    }
}
