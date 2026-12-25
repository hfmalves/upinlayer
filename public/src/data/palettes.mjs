export const primaryColors = ['blue','green','orange','teal','purple','red','yellow','pink','gray','black'];
export const workspaceColors = [...primaryColors,'white'];
export const displayColor = key => key === 'auto' ? 'Match workspace' : key[0].toUpperCase() + key.slice(1);
