import React from 'react';
import classNames from 'classnames';

const Button = ({ children, variant = 'primary', size = 'medium', className, ...props }) => {
  const variants = {
    primary: 'bg-blue-600 hover:bg-blue-700 text-white',
    secondary: 'bg-gray-100 hover:bg-gray-200 text-gray-800',
    outline: 'border border-gray-300 hover:bg-gray-50',
  };

  const sizes = {
    small: 'px-3 py-1 text-sm',
    medium: 'px-4 py-2',
    large: 'px-6 py-3 text-lg',
  };

  const classes = classNames(
    'rounded font-medium transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-blue-400',
    variants[variant],
    sizes[size],
    className
  );

  return (
    <button className={classes} {...props}>
      {children}
    </button>
  );
};

export default Button;